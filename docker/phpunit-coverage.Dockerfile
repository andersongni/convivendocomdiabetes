FROM php:8.3-cli-bookworm

RUN set -eux; \
	apt-get update; \
	apt-get install -y --no-install-recommends libzip-dev $PHPIZE_DEPS unzip; \
	docker-php-ext-install zip; \
	pecl install pcov; \
	docker-php-ext-enable pcov; \
	apt-get purge -y --auto-remove $PHPIZE_DEPS; \
	rm -rf /var/lib/apt/lists/*

WORKDIR /app