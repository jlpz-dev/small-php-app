#!/bin/bash
# The purpose of this script is to hand PID 1 to apache so it can run as PID 1 for the life of the container

set -e

# Volume mounts override build-time permissions. We fix ownership here at runtime before Apache starts so it can write to db
chown -R www-data:www-data /var/www/html/db

# Means "all arguments passed to this script" and in this case its apache2-foreground from the CMD line in the Dockerfile
# `exec` specifically replaces the current process with Apache rather than spawning as a child. Important bc docker tracks lifecycle of PID 1
exec "$@" 