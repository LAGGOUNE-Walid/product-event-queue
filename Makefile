.PHONY: help up down run_cmd_php shell_php composer_install composer_update test coverage lint fix analyse run bench

DOCKER_RUN = docker compose run --rm vgl-cc-php-cli

help: ## Display this help screen
	@echo "Usage: make [target]"
	@sed -e ':a' -e 'N' -e 's/\\\n//' -e 'ba' $(MAKEFILE_LIST) | \
	awk ' \
		/^## [A-Za-z0-9]/ { \
			print "\n\033[33m" substr($$0, 4) "\033[0m"; \
		} \
		/^[a-zA-Z0-9_-]+:.*##/ { \
			printf "  \033[36m%-25s\033[0m %s\n", $$1, substr($$0, index($$0, "##") + 3); \
		}' | sed 's/://'

up: ## Start the containers
	docker compose up -d

down: ## Stop all containers
	docker compose down

run_cmd_php: ## Run command in PHP container (use CMD=...)
	$(DOCKER_RUN) sh -c "$(CMD)"

shell_php: ## Open interactive shell in PHP container
	$(DOCKER_RUN) -it --entrypoint bash

# Composer
##########
composer_install: ## Install composer dependencies
	$(DOCKER_RUN) sh -c "composer install"

composer_update: ## Update composer package (use PACKAGE=name)
	$(DOCKER_RUN) sh -c "composer update $(PACKAGE)"

# Tests
#######
test: ## Run tests
	$(DOCKER_RUN) sh -c "composer test"

coverage: ## Run tests with code coverage report (HTML in coverage/, summary on stdout)
	$(DOCKER_RUN) sh -c "composer coverage"

# Linting
#########
lint: ## Run code style check (PHP_CodeSniffer, PSR-12)
	$(DOCKER_RUN) sh -c "composer lint"

fix: ## Auto-fix code style violations (PHPCBF)
	$(DOCKER_RUN) sh -c "composer fix"

analyse: ## Run static analysis (PHPStan, level 8)
	$(DOCKER_RUN) sh -c "composer analyse"

# Run
#####
run: ## Run application
	$(DOCKER_RUN) sh -c "php test_run.php"

# Benchmark
###########
bench: ## Benchmark Writer vs StreamWriter for repeated writes to one key (use N=iterations)
	$(DOCKER_RUN) sh -c "php bench/writer_vs_streamwriter.php"
