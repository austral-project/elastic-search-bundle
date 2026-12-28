# Austral Elastic Search

[![Version](https://img.shields.io/packagist/v/austral/elastic-search-bundle?label=version)](https://packagist.org/packages/austral/elastic-search-bundle)
[![CI](https://github.com/austral-project/elastic-search-bundle/actions/workflows/ci.yml/badge.svg?branch=4.x)](https://github.com/austral-project/elastic-search-bundle/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/austral/elastic-search-bundle/php?version=4.x-dev)](https://packagist.org/packages/austral/elastic-search-bundle)
[![Symfony](https://img.shields.io/badge/symfony-7.4-black)](https://symfony.com/releases/7.4)
[![License](https://img.shields.io/github/license/austral-project/elastic-search-bundle)](LICENSE)

Austral Elastic Search Bundle

> This bundle is part of [Austral](https://github.com/austral-project), a modular back office and CMS for Symfony.

## Requirements

- PHP 8.4 or higher
- Symfony 7.4
- An Elasticsearch 8 or 9 server, with the PHP client of the same major version (`composer require elasticsearch/elasticsearch:^8.19` for a server 8)

## Installation

```bash
composer require austral/elastic-search-bundle
```

If you do not use Symfony Flex, register the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\ElasticSearchBundle\AustralElasticSearchBundle::class => ['all' => true],
];
```

## Configuration

```yaml
# config/packages/austral_elastic_search.yaml
austral_elastic_search:
    enabled: true                  # default: false (the entities are not indexed when they are saved)
    index_name: my-site            # one by website and by environment
    hosts:
        - '%env(ELASTICSEARCH_URL)%'
    logger:
        enabled: true              # every request, in var/log/elastic-search_<environment>.log
```

## Usage

Choose the entities and their fields:

```php
use Austral\ElasticSearchBundle\Attribute\ElasticSearch;
use Austral\ElasticSearchBundle\Attribute\ElasticSearchField;

#[ElasticSearch(name: 'article')]
class Article extends Entity
{
  #[ElasticSearchField(name: 'title')]
  protected string $name = '';

  #[ElasticSearchField(name: 'content')]
  public function searchContent(): string
  {
    return strip_tags((string) $this->body);
  }
}
```

Create the index and fill it. It then follows each change of the entities:

```bash
php bin/console austral:elastic-search --drop --create --hydrate
```

Search the words typed by a visitor:

```php
$results = $elasticSearch->searchByQuery('beach', offset: 0, limit: 20, language: 'en');

$results->getNbResults();
foreach ($results->getSearchObjects() as $result)
{
  $result->getTitle();
  $result->getObjectId();
  $result->getHightLightByKey('title');   // escaped HTML, the words found in a <span>
}
```

- A translated entity has one document by language. With `language`, an entity that is not translated is not found.
- `searchByFiltres()` takes any query of Elasticsearch.
- The search throws the exceptions of the client (server down, index absent): catch them in the application.

## Documentation

The full documentation is available at https://austral.dev.

## Versions

| Bundle | Symfony | PHP | Branch |
|--------|---------|-----|---------|
| 4.x    | 7.4     | ≥ 8.4 | `4.x` |
| 3.1    | 5.4 / 6.4 | ≥ 8.0 | `3.1` (maintenance) |

See the [CHANGELOG](CHANGELOG.md) and, to upgrade from 3.1, [UPGRADE-4.0](UPGRADE-4.0.md).

## Contributing

Contributions are welcome: see the [contributing guide](https://github.com/austral-project/.github/blob/master/CONTRIBUTING.md). To report a security issue, follow the [security policy](https://github.com/austral-project/.github/blob/master/SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

## Credits

Created by [Matthieu Beurel](https://www.mbeurel.com). Sponsored by [Yipikai Studio](https://yipikai.studio).

Austral V4 is designed and maintained by Matthieu Beurel. Parts of the code, tests and documentation were written with the assistance of Claude (Anthropic); every change is reviewed by the maintainer.
