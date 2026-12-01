#!/bin/sh
set -eu

cd /home/ec2-user/laravel
compose=/home/ec2-user/.docker/cli-plugins/docker-compose

"$compose" --env-file .env.prod -f docker/docker-compose.ec2.yml \
    -f docker/docker-compose.ec2-acme.yml -f docker/docker-compose.ec2-https.yml \
    run --rm certbot renew --quiet --cert-name fitness-domain "$@"

"$compose" --env-file .env.prod -f docker/docker-compose.ec2.yml \
    -f docker/docker-compose.ec2-acme.yml -f docker/docker-compose.ec2-https.yml \
    exec -T app nginx -s reload
