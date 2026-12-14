FROM php:8.3-cli
RUN apt-get update -qq \
	&& apt-get install -y -qq libzip-dev git unzip >/dev/null \
	&& docker-php-ext-install zip mysqli >/dev/null \
	&& pecl install pcov >/dev/null \
	&& docker-php-ext-enable pcov \
	&& rm -rf /var/lib/apt/lists/*
WORKDIR /app
