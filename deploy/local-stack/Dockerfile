# The Exponential image plus what serverless mode needs: the AWS SDK (S3 DFS backend) and the Valkey extensions.
# Used by compose.yml of this directory (Redmine #16915).
ARG EXP_TAG=edge
FROM ghcr.io/se7enxweb/exponential:${EXP_TAG}
USER root
RUN cd /var/www/exponential \
 && COMPOSER_ALLOW_SUPERUSER=1 composer require --no-interaction --no-progress --update-no-dev \
      "aws/aws-sdk-php:^3.300" "se7enxweb/sevenx_valkey:~1.0.7" "se7enxweb/sevenx_valkey_cache:~1.0.2.16" \
 && php bin/php/ezpgenerateautoloads.php -e
COPY --chmod=0755 start.sh /usr/local/bin/exp-local-stack-start
USER www-data
ENTRYPOINT ["/usr/bin/tini", "--", "/usr/local/bin/exp-local-stack-start"]
