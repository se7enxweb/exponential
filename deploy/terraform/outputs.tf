output "site_url" { value = local.site_url }
output "distribution_domain" { value = aws_cloudfront_distribution.site.domain_name }
output "web_function" { value = aws_lambda_function.web.function_name }
output "console_function" { value = aws_lambda_function.console.function_name }
output "storage_bucket" { value = aws_s3_bucket.storage.id }
output "assets_bucket" { value = aws_s3_bucket.assets.id }
output "database_endpoint" { value = aws_db_proxy.db.endpoint }
output "cache_endpoint" { value = aws_elasticache_serverless_cache.cache.endpoint[0].address }
