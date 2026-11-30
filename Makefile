.PHONY: all lint test

MARKDOWNLINT_IMAGE = davidanson/markdownlint-cli2:v0.17.2

all: lint test

lint:
	docker run --rm -v "$(CURDIR):/workdir:ro" $(MARKDOWNLINT_IMAGE) "**/*.md"

test:
	tests/run.sh
