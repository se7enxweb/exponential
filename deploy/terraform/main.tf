data "aws_region" "current" {}
data "aws_caller_identity" "current" {}
data "aws_availability_zones" "available" { state = "available" }

locals {
  mysql    = var.database_engine == "mysql"
  db_port  = local.mysql ? 3306 : 5432
  site_url = var.domain_name != "" ? "https://${var.domain_name}" : "https://${aws_cloudfront_distribution.site.domain_name}"
}

# ---- network
resource "aws_vpc" "main" {
  cidr_block           = var.vpc_cidr
  enable_dns_support   = true
  enable_dns_hostnames = true
  tags                 = { Name = var.name }
}
resource "aws_subnet" "private" {
  count             = 2
  vpc_id            = aws_vpc.main.id
  cidr_block        = cidrsubnet(var.vpc_cidr, 8, count.index + 1)
  availability_zone = data.aws_availability_zones.available.names[count.index]
}
resource "aws_route_table" "private" { vpc_id = aws_vpc.main.id }
resource "aws_route_table_association" "private" {
  count          = 2
  subnet_id      = aws_subnet.private[count.index].id
  route_table_id = aws_route_table.private.id
}
resource "aws_vpc_endpoint" "s3" {
  vpc_id            = aws_vpc.main.id
  service_name      = "com.amazonaws.${data.aws_region.current.region}.s3"
  vpc_endpoint_type = "Gateway"
  route_table_ids   = [aws_route_table.private.id]
}
resource "aws_security_group" "functions" {
  name   = "${var.name}-functions"
  vpc_id = aws_vpc.main.id
  egress {
    from_port   = 0
    to_port     = 0
    protocol    = "-1"
    cidr_blocks = ["0.0.0.0/0"]
  }
}
resource "aws_security_group" "data" {
  name   = "${var.name}-data"
  vpc_id = aws_vpc.main.id
  ingress {
    from_port       = local.db_port
    to_port         = local.db_port
    protocol        = "tcp"
    security_groups = [aws_security_group.functions.id]
    self            = true
  }
  ingress {
    from_port       = 6379
    to_port         = 6380
    protocol        = "tcp"
    security_groups = [aws_security_group.functions.id]
  }
  egress {
    from_port   = 0
    to_port     = 0
    protocol    = "-1"
    cidr_blocks = ["0.0.0.0/0"]
  }
}

# ---- buckets
resource "aws_s3_bucket" "storage" { bucket_prefix = "${var.name}-storage-" }
resource "aws_s3_bucket" "assets" { bucket_prefix = "${var.name}-assets-" }
resource "aws_s3_bucket_versioning" "storage" {
  bucket = aws_s3_bucket.storage.id
  versioning_configuration { status = "Enabled" }
}
resource "aws_s3_bucket_public_access_block" "storage" {
  bucket                  = aws_s3_bucket.storage.id
  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}
resource "aws_s3_bucket_public_access_block" "assets" {
  bucket                  = aws_s3_bucket.assets.id
  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}
resource "aws_s3_bucket_policy" "storage" {
  bucket = aws_s3_bucket.storage.id
  policy = jsonencode({
    Statement = [{
      Effect    = "Allow"
      Principal = { Service = "cloudfront.amazonaws.com" }
      Action    = "s3:GetObject"
      Resource  = ["${aws_s3_bucket.storage.arn}/var/*/storage/*", "${aws_s3_bucket.storage.arn}/var/*/cache/public/*"]
      Condition = { StringEquals = { "AWS:SourceArn" = aws_cloudfront_distribution.site.arn } }
    }]
  })
}
resource "aws_s3_bucket_policy" "assets" {
  bucket = aws_s3_bucket.assets.id
  policy = jsonencode({
    Statement = [{
      Effect    = "Allow"
      Principal = { Service = "cloudfront.amazonaws.com" }
      Action    = "s3:GetObject"
      Resource  = "${aws_s3_bucket.assets.arn}/*"
      Condition = { StringEquals = { "AWS:SourceArn" = aws_cloudfront_distribution.site.arn } }
    }]
  })
}

# ---- database: Aurora Serverless v2 behind RDS Proxy
resource "random_password" "db" {
  length  = 32
  special = false
}
resource "aws_secretsmanager_secret" "db" { name_prefix = "${var.name}-db-" }
resource "aws_secretsmanager_secret_version" "db" {
  secret_id     = aws_secretsmanager_secret.db.id
  secret_string = jsonencode({ username = "exponential", password = random_password.db.result })
}
resource "aws_db_subnet_group" "db" {
  name       = "${var.name}-db"
  subnet_ids = aws_subnet.private[*].id
}
resource "aws_rds_cluster" "db" {
  cluster_identifier        = "${var.name}-db"
  engine                    = local.mysql ? "aurora-mysql" : "aurora-postgresql"
  database_name             = var.database_name
  master_username           = "exponential"
  master_password           = random_password.db.result
  db_subnet_group_name      = aws_db_subnet_group.db.name
  vpc_security_group_ids    = [aws_security_group.data.id]
  storage_encrypted         = true
  final_snapshot_identifier = "${var.name}-db-final"
  serverlessv2_scaling_configuration {
    min_capacity = var.database_min_capacity
    max_capacity = var.database_max_capacity
  }
}
resource "aws_rds_cluster_instance" "db" {
  cluster_identifier = aws_rds_cluster.db.id
  instance_class     = "db.serverless"
  engine             = aws_rds_cluster.db.engine
}
resource "aws_iam_role" "proxy" {
  name               = "${var.name}-db-proxy"
  assume_role_policy = jsonencode({ Statement = [{ Effect = "Allow", Principal = { Service = "rds.amazonaws.com" }, Action = "sts:AssumeRole" }] })
  inline_policy {
    name   = "read-secret"
    policy = jsonencode({ Statement = [{ Effect = "Allow", Action = "secretsmanager:GetSecretValue", Resource = aws_secretsmanager_secret.db.arn }] })
  }
}
resource "aws_db_proxy" "db" {
  name                   = "${var.name}-db"
  engine_family          = local.mysql ? "MYSQL" : "POSTGRESQL"
  role_arn               = aws_iam_role.proxy.arn
  vpc_subnet_ids         = aws_subnet.private[*].id
  vpc_security_group_ids = [aws_security_group.data.id]
  require_tls            = true
  auth {
    auth_scheme = "SECRETS"
    secret_arn  = aws_secretsmanager_secret.db.arn
    iam_auth    = "DISABLED"
  }
}
resource "aws_db_proxy_default_target_group" "db" { db_proxy_name = aws_db_proxy.db.name }
resource "aws_db_proxy_target" "db" {
  db_proxy_name         = aws_db_proxy.db.name
  target_group_name     = aws_db_proxy_default_target_group.db.name
  db_cluster_identifier = aws_rds_cluster.db.id
}

# ---- cache: ElastiCache Serverless for Valkey with an ACL user
resource "random_password" "cache" {
  length  = 32
  special = false
}
resource "aws_elasticache_user" "app" {
  user_id       = "${var.name}-app"
  user_name     = "exponential"
  engine        = "valkey"
  access_string = "on ~* +@all -@dangerous"
  authentication_mode {
    type      = "password"
    passwords = [random_password.cache.result]
  }
}
resource "aws_elasticache_user" "default" {
  user_id       = "${var.name}-default"
  user_name     = "default"
  engine        = "valkey"
  access_string = "off ~* -@all"
  authentication_mode { type = "no-password-required" }
}
resource "aws_elasticache_user_group" "app" {
  user_group_id = "${var.name}-users"
  engine        = "valkey"
  user_ids      = [aws_elasticache_user.default.user_id, aws_elasticache_user.app.user_id]
}
resource "aws_elasticache_serverless_cache" "cache" {
  name               = "${var.name}-cache"
  engine             = "valkey"
  subnet_ids         = aws_subnet.private[*].id
  security_group_ids = [aws_security_group.data.id]
  user_group_id      = aws_elasticache_user_group.app.user_group_id
}

# ---- functions
resource "aws_iam_role" "functions" {
  name               = "${var.name}-functions"
  assume_role_policy = jsonencode({ Statement = [{ Effect = "Allow", Principal = { Service = "lambda.amazonaws.com" }, Action = "sts:AssumeRole" }] })
}
resource "aws_iam_role_policy_attachment" "vpc" {
  role       = aws_iam_role.functions.name
  policy_arn = "arn:aws:iam::aws:policy/service-role/AWSLambdaVPCAccessExecutionRole"
}
resource "aws_iam_role_policy" "functions" {
  role = aws_iam_role.functions.id
  policy = jsonencode({ Statement = [
    { Effect = "Allow", Action = ["s3:GetObject", "s3:PutObject", "s3:DeleteObject", "s3:AbortMultipartUpload", "s3:ListMultipartUploadParts"], Resource = "${aws_s3_bucket.storage.arn}/*" },
    { Effect = "Allow", Action = "s3:ListBucket", Resource = aws_s3_bucket.storage.arn },
    { Effect = "Allow", Action = "ses:SendRawEmail", Resource = "*" },
  ] })
}
locals {
  environment = {
    EXP_WRITABLE_DIR                                          = "/tmp/exp"
    EXP_LOG_OUTPUT                                            = "stderr"
    EXP_LOG_FORMAT                                            = "json"
    EXP_INI__site__DatabaseSettings__DatabaseImplementation   = local.mysql ? "ezmysqli" : "ezpostgresql"
    EXP_INI__site__DatabaseSettings__Server                   = aws_db_proxy.db.endpoint
    EXP_INI__site__DatabaseSettings__Port                     = tostring(local.db_port)
    EXP_INI__site__DatabaseSettings__Database                 = var.database_name
    EXP_INI__site__DatabaseSettings__User                     = "exponential"
    EXP_INI__site__DatabaseSettings__Password                 = random_password.db.result
    EXP_INI__file__ClusteringSettings__FileHandler            = "expDispatchClusterFileHandler"
    EXP_INI__file__DispatchClusteringSettings__CacheHandler   = "sevenxValkeyClusterFileHandler"
    EXP_INI__file__DispatchClusteringSettings__StorageHandler = "eZDFSFileHandler"
    EXP_INI__file__eZDFSClusteringSettings__DBBackend         = local.mysql ? "eZDFSFileHandlerMySQLiBackend" : "expDFSFileHandlerPostgresqlBackend"
    EXP_INI__file__eZDFSClusteringSettings__DFSBackend        = "expDFSFileHandlerS3Backend"
    EXP_INI__file__eZDFSClusteringSettings__DBHost            = aws_db_proxy.db.endpoint
    EXP_INI__file__eZDFSClusteringSettings__DBPort            = tostring(local.db_port)
    EXP_INI__file__eZDFSClusteringSettings__DBName            = var.database_name
    EXP_INI__file__eZDFSClusteringSettings__DBUser            = "exponential"
    EXP_INI__file__eZDFSClusteringSettings__DBPassword        = random_password.db.result
    EXP_INI__file__eZDFSS3Settings__Bucket                    = aws_s3_bucket.storage.id
    EXP_INI__file__eZDFSS3Settings__Region                    = data.aws_region.current.region
    EXP_INI__site__FileSettings__ExpiryStorage                = "sevenxValkeyExpiryStorage"
    EXP_INI__valkey__ValkeySettings__Mode                     = "cluster"
    EXP_INI__valkey__ValkeySettings__Seeds                    = jsonencode(["${aws_elasticache_serverless_cache.cache.endpoint[0].address}:${aws_elasticache_serverless_cache.cache.endpoint[0].port}"])
    EXP_INI__valkey__ValkeySettings__TLS                      = "enabled"
    EXP_INI__valkey__ValkeySettings__Username                 = "exponential"
    EXP_INI__valkey__ValkeySettings__PasswordEnvVar           = "VALKEY_PASSWORD"
    VALKEY_PASSWORD                                           = random_password.cache.result
  }
}
resource "aws_lambda_function" "web" {
  function_name = "${var.name}-web"
  role          = aws_iam_role.functions.arn
  package_type  = "Image"
  image_uri     = var.image_uri
  memory_size   = var.web_memory
  timeout       = var.web_timeout
  image_config { command = ["index.php"] }
  vpc_config {
    subnet_ids         = aws_subnet.private[*].id
    security_group_ids = [aws_security_group.functions.id]
  }
  environment { variables = local.environment }
}
resource "aws_lambda_function" "console" {
  function_name = "${var.name}-console"
  role          = aws_iam_role.functions.arn
  package_type  = "Image"
  image_uri     = var.image_uri
  memory_size   = 1024
  timeout       = 900
  image_config {
    entry_point = ["/opt/bootstrap"]
    command     = ["runcronjobs.php"]
  }
  vpc_config {
    subnet_ids         = aws_subnet.private[*].id
    security_group_ids = [aws_security_group.functions.id]
  }
  environment { variables = merge(local.environment, { BREF_RUNTIME = "console" }) }
}
resource "aws_lambda_function_url" "web" {
  function_name      = aws_lambda_function.web.function_name
  authorization_type = "AWS_IAM"
}
resource "aws_lambda_permission" "cloudfront" {
  statement_id           = "cloudfront"
  action                 = "lambda:InvokeFunctionUrl"
  function_name          = aws_lambda_function.web.function_name
  principal              = "cloudfront.amazonaws.com"
  source_arn             = aws_cloudfront_distribution.site.arn
  function_url_auth_type = "AWS_IAM"
}

# ---- cronjob parts
resource "aws_iam_role" "scheduler" {
  name               = "${var.name}-scheduler"
  assume_role_policy = jsonencode({ Statement = [{ Effect = "Allow", Principal = { Service = "scheduler.amazonaws.com" }, Action = "sts:AssumeRole" }] })
  inline_policy {
    name   = "invoke-console"
    policy = jsonencode({ Statement = [{ Effect = "Allow", Action = "lambda:InvokeFunction", Resource = aws_lambda_function.console.arn }] })
  }
}
resource "aws_scheduler_schedule" "part" {
  for_each            = var.schedules
  name                = "${var.name}-cron-${each.key == "" ? "default" : each.key}"
  schedule_expression = each.value
  flexible_time_window { mode = "OFF" }
  target {
    arn      = aws_lambda_function.console.arn
    role_arn = aws_iam_role.scheduler.arn
    input    = jsonencode(trimspace("${each.key} --siteaccess=${var.siteaccess} --time-budget=840"))
    retry_policy { maximum_retry_attempts = 0 }
  }
}

# ---- CloudFront
resource "aws_cloudfront_origin_access_control" "s3" {
  name                              = "${var.name}-s3"
  origin_access_control_origin_type = "s3"
  signing_behavior                  = "always"
  signing_protocol                  = "sigv4"
}
resource "aws_cloudfront_origin_access_control" "lambda" {
  name                              = "${var.name}-lambda"
  origin_access_control_origin_type = "lambda"
  signing_behavior                  = "always"
  signing_protocol                  = "sigv4"
}
locals {
  cached = "658327ea-f89d-4fab-a63d-7e88639e58f6" # CachingOptimized
  static_paths = {
    "/var/*/storage/*"      = "storage"
    "/var/*/cache/public/*" = "storage"
    "/design/*"             = "assets"
    "/extension/*"          = "assets"
    "/share/icons/*"        = "assets"
  }
}
resource "aws_cloudfront_distribution" "site" {
  enabled      = true
  http_version = "http2and3"
  aliases      = var.domain_name != "" ? [var.domain_name] : []
  origin {
    origin_id                = "web"
    domain_name              = split("/", aws_lambda_function_url.web.function_url)[2]
    origin_access_control_id = aws_cloudfront_origin_access_control.lambda.id
    custom_origin_config {
      http_port              = 80
      https_port             = 443
      origin_protocol_policy = "https-only"
      origin_ssl_protocols   = ["TLSv1.2"]
    }
  }
  origin {
    origin_id                = "storage"
    domain_name              = aws_s3_bucket.storage.bucket_regional_domain_name
    origin_access_control_id = aws_cloudfront_origin_access_control.s3.id
  }
  origin {
    origin_id                = "assets"
    domain_name              = aws_s3_bucket.assets.bucket_regional_domain_name
    origin_access_control_id = aws_cloudfront_origin_access_control.s3.id
  }
  default_cache_behavior {
    target_origin_id         = "web"
    viewer_protocol_policy   = "redirect-to-https"
    allowed_methods          = ["GET", "HEAD", "OPTIONS", "PUT", "POST", "PATCH", "DELETE"]
    cached_methods           = ["GET", "HEAD"]
    cache_policy_id          = "4135ea2d-6df8-44a3-9df3-4b5a84be39ad" # CachingDisabled
    origin_request_policy_id = "b689b0a8-53d0-40ab-baf2-68738e2966ac" # AllViewerExceptHostHeader
  }
  dynamic "ordered_cache_behavior" {
    for_each = local.static_paths
    content {
      path_pattern           = ordered_cache_behavior.key
      target_origin_id       = ordered_cache_behavior.value
      viewer_protocol_policy = "redirect-to-https"
      allowed_methods        = ["GET", "HEAD"]
      cached_methods         = ["GET", "HEAD"]
      cache_policy_id        = local.cached
    }
  }
  restrictions {
    geo_restriction { restriction_type = "none" }
  }
  viewer_certificate {
    cloudfront_default_certificate = var.domain_name == ""
    acm_certificate_arn            = var.domain_name != "" ? var.certificate_arn : null
    ssl_support_method             = var.domain_name != "" ? "sni-only" : null
    minimum_protocol_version       = var.domain_name != "" ? "TLSv1.2_2021" : null
  }
}
