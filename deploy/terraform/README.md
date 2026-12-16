# Exponential on AWS Lambda: Terraform / OpenTofu module

The same architecture as the SAM template in [`deploy/aws-lambda`](../aws-lambda/); guide:
[Running serverless](../../doc/eng-us/guides/serverless/README.md).

```bash
tofu init
tofu apply -var image_uri=<account>.dkr.ecr.eu-central-1.amazonaws.com/exponential:<tag> -var database_engine=postgresql
```

Variables: `name`, `image_uri`, `database_engine` (`mysql` or `postgresql`), `database_name`,
`database_min_capacity`, `database_max_capacity`, `web_memory`, `web_timeout`, `siteaccess`, `schedules` (cronjob part
=> schedule expression), `domain_name`, `certificate_arn`, `vpc_cidr`. Outputs: `site_url`, the function names, the
buckets and the database and cache endpoints. The database and cache passwords are generated and kept in the state:
keep the state in an encrypted backend.
