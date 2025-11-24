FROM ghcr.io/openai/codex-universal:latest

# Tell codex-universal which runtimes we want
ENV CODEX_ENV_PHP_VERSION=8.4
ENV CODEX_ENV_GO_VERSION=1.23.8

USER root

WORKDIR /workspace/app

# Basic deps: PHP CLI + common extensions, git, curl, unzip, certificates
RUN apt-get update && \
    apt-get install -y --no-install-recommends \
        php-cli php-mbstring php-xml php-curl php-zip \
        git curl unzip ca-certificates && \
    rm -rf /var/lib/apt/lists/*

# Install Composer globally
RUN curl -sS https://getcomposer.org/installer | php -- \
      --install-dir=/usr/local/bin --filename=composer

# Copy app code into the image
COPY . .

# Install PHP dependencies from composer.json
RUN composer install --no-dev --optimize-autoloader

# Make sure start script is executable
RUN chmod +x start.sh

EXPOSE 10000

CMD ["./start.sh"]
