variable "name" {
  description = "Name prefix of every resource"
  type        = string
  default     = "exponential"
}
variable "image_uri" {
  description = "The image built by deploy/aws-lambda/build.sh (ECR URI with tag)"
  type        = string
}
variable "database_engine" {
  description = "mysql (Aurora MySQL) or postgresql (Aurora PostgreSQL), both Serverless v2"
  type        = string
  default     = "mysql"
  validation {
    condition     = contains(["mysql", "postgresql"], var.database_engine)
    error_message = "database_engine is mysql or postgresql."
  }
}
variable "database_name" {
  type    = string
  default = "exponential"
}
variable "database_min_capacity" {
  type    = number
  default = 0.5
}
variable "database_max_capacity" {
  type    = number
  default = 4
}
variable "web_memory" {
  type    = number
  default = 1024
}
variable "web_timeout" {
  type    = number
  default = 60
}
variable "siteaccess" {
  description = "Siteaccess the scheduled cronjob parts run in"
  type        = string
  default     = "site"
}
variable "schedules" {
  description = "Cronjob part => schedule expression"
  type        = map(string)
  default = {
    ""           = "rate(1 minute)"
    "frequent"   = "rate(5 minutes)"
    "infrequent" = "rate(1 hour)"
  }
}
variable "domain_name" {
  type    = string
  default = ""
}
variable "certificate_arn" {
  description = "ACM certificate in us-east-1 for domain_name"
  type        = string
  default     = ""
}
variable "vpc_cidr" {
  type    = string
  default = "10.40.0.0/16"
}
