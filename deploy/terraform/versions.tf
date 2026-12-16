# Exponential on AWS Lambda as a Terraform / OpenTofu module (Redmine #16915): the same architecture as
# deploy/aws-lambda/template.yaml (SAM). See README.md.
terraform {
  required_version = ">= 1.6"
  required_providers {
    aws    = { source = "hashicorp/aws", version = ">= 6.0" }
    random = { source = "hashicorp/random", version = ">= 3.5" }
  }
}
