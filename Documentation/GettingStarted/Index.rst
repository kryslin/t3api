.. _getting-started:

================
Getting started
================

What does it do
================

T3api provides a configurable and customizable REST API for Extbase models. API resources, their operations, filters
and access rules are configured with PHP attributes on the model class (or on a class extending a model of another
extension, see :ref:`integration`) or in :ref:`YAML files <yaml-configuration>`, output of the models with PHP
attributes or YAML serializer metadata.

Most configuration options follow `API Platform <https://api-platform.com>`__, so they are familiar to developers who
know this framework.

Responses use `JSON-LD <https://json-ld.org/>`__ and `Hydra <https://www.hydra-cg.com/>`__ (partial support), which
allows frontend applications to discover resources, filters and pagination from the responses.


Installation
============

Supported versions:

.. list-table::
   :header-rows: 1

   * - TYPO3
     - PHP
   * - 13.4
     - 8.2 - 8.5
   * - 14
     - 8.2 - 8.5

Run

.. code-block:: bash

    composer require sourcebroker/t3api


Configuration
=============

Route enhancer
++++++++++++++

Import route enhancer by adding following lines at the bottom of your site ``config.yaml``:

.. code-block:: yaml

   imports:
     - { resource: "EXT:t3api/Configuration/Routing/config.yaml" }

.. _route-enhancer:

If you do not want to use import you can also manually add new route enhancer of type ``T3apiResourceEnhancer`` directly
in your site configuration.

.. code-block:: yaml

    routeEnhancers:
      T3api:
        type: T3apiResourceEnhancer

.. _getting-started_base-path:

Default base path to api requests is: ``_api``. To change it, it is needed to extend route enhancer configuration by
``basePath`` property, as in example below:

.. code-block:: yaml

    routeEnhancers:
      T3api:
        type: T3apiResourceEnhancer
        basePath: 'my_custom_api_basepath'


Creating API resource
======================

Next step is to make an API resource from our entity.
To map Extbase model to API resource it is just needed to add ``SourceBroker\T3api\Attribute\ApiResource`` attribute
to our model class and define at least one :ref:`operation <operations>` (endpoint):

.. code-block:: php

    use SourceBroker\T3api\Attribute\ApiResource;
    use SourceBroker\T3api\Attribute\Operation\Get;
    use SourceBroker\T3api\Attribute\Operation\GetCollection;

    #[ApiResource(
        operations: [
            new GetCollection(path: '/items'),
            new Get(path: '/items/{id}'),
        ],
    )]
    class Item extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
    {
    }

After flushing caches the items are available under ``https://example.com/_api/items`` and single item under ``https://example.com/_api/items/1``.

.. note::
    By default all properties of the entity are returned. Use :ref:`serialization context groups <serialization_context-groups>`
    to control which properties are exposed.

.. note::
    API resource can be created only from class which:

    - Extends ``\TYPO3\CMS\Extbase\DomainObject\AbstractDomainObject``.
    - Is kept in path ``EXT:{extkey}/Classes/Domain/Model`` (can be changed, see :ref:`customization_api-resource-path`).
    - Exists in enabled extension.

.. _getting-started_attributes:

Attributes
++++++++++

``ApiResource``, ``ApiFilter``, ``ORM\Cascade`` and serializer metadata (``Serializer\Groups``,
``Serializer\VirtualProperty``, ``Serializer\Type\Image`` and others) are PHP attributes of namespace
``SourceBroker\T3api\Attribute``. Options are constructor arguments of the attributes.

Operations of ``ApiResource`` are objects of namespace ``SourceBroker\T3api\Attribute\Operation`` (see
:ref:`operations`), settings are objects of namespace ``SourceBroker\T3api\Attribute\Settings`` (``Pagination``,
``ResponseCache``, ``CacheInvalidation``, ``Persistence``, ``Upload``), set for the resource or for a single operation:

.. code-block:: php

    #[ApiResource(
        operations: [
            new GetCollection(path: '/items', pagination: new Pagination(itemsPerPage: 10)),
            new Get(path: '/items/{id}'),
        ],
        persistence: new Persistence(storagePid: 3),
    )]

Filter class is the first argument of ``ApiFilter`` attribute, other options are named arguments. The attribute can be
repeated:

.. code-block:: php

    #[ApiFilter(SearchFilter::class, properties: ['title' => 'partial'])]
    #[ApiFilter(OrderFilter::class, properties: ['title', 'datetime'])]

Required values are constructor arguments, e.g. ``Serializer\Groups(['api_item'])``, ``Serializer\MaxDepth(2)``,
``Serializer\SerializedName('name')``, ``Serializer\Type\RecordUri('tx_news')`` and
``Serializer\Type\CurrentFeUser(User::class)``. An attribute without them (e.g. ``#[Groups]``) results in an
exception with the class and property or method where it is used.

API resources can be also configured in YAML, see :ref:`yaml-configuration`, and serializer metadata in YAML, see
:ref:`serialization`.

.. _getting-started_migration-from-annotations:

Upgrading from 5.x - migration from annotations
-----------------------------------------------

t3api 6.0 does not read Doctrine annotations (``@T3api\ApiResource``, ``@ApiFilter`` etc.) anymore and namespace
``SourceBroker\T3api\Annotation`` is removed. Operations and settings of ``ApiResource`` are objects instead of arrays
in ``collectionOperations``, ``itemOperations`` and ``attributes``. Both can be migrated with
`Rector <https://getrector.com>`__ in one run:

.. code-block:: php
   :caption: rector.php

   use Rector\Config\RectorConfig;
   use Rector\Php80\Rector\Class_\AnnotationToAttributeRector;
   use Rector\Php80\ValueObject\AnnotationToAttribute;
   use Rector\Renaming\Rector\Name\RenameClassRector;
   use SourceBroker\T3api\Rector\ApiResourceArrayToObjectsRector;
   use SourceBroker\T3api\Rector\FilterPropertyOperationParameterRector;
   use SourceBroker\T3api\Rector\StaticExtensionMethodToInstanceRector;

   $classes = [
       'ApiResource', 'ApiFilter', 'ORM\Cascade',
       'Serializer\Exclude', 'Serializer\Groups', 'Serializer\MaxDepth', 'Serializer\ReadOnlyProperty',
       'Serializer\SerializedName', 'Serializer\VirtualProperty',
       'Serializer\Type\CurrentFeUser', 'Serializer\Type\Image', 'Serializer\Type\PasswordHash',
       'Serializer\Type\RecordUri', 'Serializer\Type\Rte', 'Serializer\Type\Typolink',
   ];

   return RectorConfig::configure()
       ->withPaths([__DIR__ . '/packages'])
       ->withImportNames(importShortClasses: false, removeUnusedImports: true)
       ->withConfiguredRule(AnnotationToAttributeRector::class, array_map(
           static fn(string $class): AnnotationToAttribute => new AnnotationToAttribute(
               'SourceBroker\T3api\Annotation\\' . $class,
               'SourceBroker\T3api\Attribute\\' . $class
           ),
           $classes
       ))
       ->withConfiguredRule(RenameClassRector::class, array_combine(
           array_map(static fn(string $class): string => 'SourceBroker\T3api\Annotation\\' . $class, $classes),
           array_map(static fn(string $class): string => 'SourceBroker\T3api\Attribute\\' . $class, $classes)
       ))
       ->withRules([
           ApiResourceArrayToObjectsRector::class,
           FilterPropertyOperationParameterRector::class,
           StaticExtensionMethodToInstanceRector::class,
       ]);

Example result:

.. code-block:: php

   // before
   /**
    * @T3api\ApiResource(
    *     collectionOperations={
    *         "get": {"path": "/items"},
    *         "post": {"method": "POST", "path": "/items", "security_post_denormalize": "frontend.user.isLoggedIn"}
    *     },
    *     itemOperations={
    *         "get": {"path": "/items/{id}"}
    *     },
    *     attributes={
    *         "pagination_items_per_page": 20,
    *         "persistence": {"storagePid": "3"}
    *     }
    * )
    */

   // after
   #[ApiResource(
       operations: [
           new GetCollection(path: '/items'),
           new Post(path: '/items', securityPostDenormalize: 'frontend.user.isLoggedIn'),
           new Get(path: '/items/{id}'),
       ],
       pagination: new Pagination(itemsPerPage: 20),
       persistence: new Persistence(storagePid: '3'),
   )]

Notes:

- Rector skips annotations without arguments and with a namespace in the name, e.g. ``@T3api\Serializer\Type\Rte``.
  Add parentheses before the migration: ``@T3api\Serializer\Type\Rte()``.
- Rector writes attributes in one line, format them with your code style tool.
- Classes of namespace ``SourceBroker\T3api\Annotation`` do not exist in t3api 6.0. Without ``withImportNames()``
  Rector writes attributes with fully qualified class names and keeps imports of the removed classes.
- Own serializer types have to implement ``SourceBroker\T3api\Attribute\Serializer\Type\TypeInterface`` and need
  ``#[\Attribute]`` and a constructor with named parameters, see ``SourceBroker\T3api\Attribute\Serializer\Type\Image``.
- ``ApiResourceArrayToObjectsRector`` migrates also ``ApiResource`` attributes with arrays, e.g. from a pre-release of
  6.0. Use only this rule when there are no annotations.
- Keys ignored by t3api 5.x are kept as named arguments, so PHP reports them (``Unknown named parameter``), e.g.
  ``denormalizationContext`` of a ``GET`` operation or pagination of an item operation. Remove them.
- ``ApiResource`` attributes which can not be migrated are left unchanged: operations or settings which are not array
  literals (e.g. a class constant) and methods without an operation class (``POST`` item operation, ``PUT``,
  ``PATCH`` or ``DELETE`` collection operation). Migrate them manually, see :ref:`operations`.
- Default pagination in ``$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination']`` uses the argument names of
  ``Pagination``. Rename the keys if you change the defaults, an old key throws an exception:

  ======================================== ===============================
  t3api 5.x                                t3api 6.0
  ======================================== ===============================
  ``pagination_enabled``                   ``enabled``
  ``pagination_client_enabled``            ``clientEnabled``
  ``pagination_items_per_page``            ``itemsPerPage``
  ``maximum_items_per_page``               ``maximumItemsPerPage``
  ``pagination_client_items_per_page``     ``clientItemsPerPage``
  ``enabled_parameter_name``               ``enabledParameterName``
  ``items_per_page_parameter_name``        ``itemsPerPageParameterName``
  ``page_parameter_name``                  ``pageParameterName``
  ======================================== ===============================

.. _getting-started_migration-extension-points:

Upgrading from 5.x - operation handlers, processors, filters and serializer
---------------------------------------------------------------------------

t3api 6.0 finds operation handlers, processors, API resource path providers, filters and serializer handlers,
subscribers and object constructors in the dependency injection container instead of lists in
``$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']``. They have to be services of the extension, see
:ref:`operations_customizing-operation-handler_services`. Remove the entries from ``ext_localconf.php`` and register
the classes as follows - an entry left in one of these lists stops API requests with an exception naming the class:

================================== =========================================================================================
t3api 5.x (``ext_localconf.php``)  t3api 6.0
================================== =========================================================================================
``operationHandlers``              implement ``OperationHandlerInterface``, priority with ``#[AsTaggedItem(priority: ...)]``
                                   (``Symfony\Component\DependencyInjection\Attribute\AsTaggedItem``)
``processors``                     implement ``ProcessorInterface``, priority with ``#[AsTaggedItem(priority: ...)]``
``apiResourcePathProviders``       implement ``ApiResourcePathProvider``
``serializerHandlers``             ``#[AsSerializerHandler]`` (``SourceBroker\T3api\Attribute``)
``serializerSubscribers``          ``#[AsSerializerSubscriber]``
``serializerObjectConstructors``   ``#[AsSerializerObjectConstructor(priority: ...)]``
================================== =========================================================================================

To disable a built-in class (before: ``unset()`` in the list), define it in :file:`Configuration/Services.yaml` of
your extension with ``autoconfigure: false``. To enable the optional ``ResourceTypeSubscriber``, see
:ref:`serialization_subscribers_resource_type_subscriber`.

Rector rules ``FilterPropertyOperationParameterRector`` and ``StaticExtensionMethodToInstanceRector`` (part of the
configuration above) migrate the code of these classes:

- ``filterProperty()`` of filters gets the ``CollectionOperation $operation`` parameter, also passed to
  ``parent::filterProperty()``, see :ref:`filtering_custom-filters`.
- ``supports()`` of operation handlers and ``getOpenApiParameters()`` of filters are not static anymore. Calls like
  ``MyHandler::supports(...)`` in other code are not migrated.

Classes which extend classes or call methods of t3api changed in 6.0 (constructors of ``Bootstrap``,
``SerializerService``, ``CommonRepository`` and others, ``CommonRepository::findFiltered()``) are listed in the
:ref:`changelog`.

Serializer metadata is not written to :file:`var/cache/code/t3api/` anymore, it is stored in the cache
``t3api_serializer_metadata``, see :ref:`serialization_metadata`. Files of previous versions are removed by "Flush all
caches" in the backend, the directory can be removed manually as well.

.. admonition:: Real examples. Run "ddev restart && ddev ci 14" and try those links below.

   Testing instance uses ``EXT:t3apinews`` which exposes ``EXT:news`` records as API resources.

   * | Main endpoint with the list of all resources:
     | `https://14.t3api.ddev.site/_api/ <https://14.t3api.ddev.site/_api/>`__
     |
   * | Collection of news:
     | `https://14.t3api.ddev.site/_api/news/news <https://14.t3api.ddev.site/_api/news/news>`__
     |
   * | Single news:
     | `https://14.t3api.ddev.site/_api/news/news/1 <https://14.t3api.ddev.site/_api/news/news/1>`__
     |

.. _getting-started_backend-module:

Backend module
==============

Backend module **Web API** shows the API of a site in `Swagger UI <https://swagger.io/tools/swagger-ui/>`__ - all
resources and operations with their parameters, filters and response schemas, generated as OpenAPI specification from
the configuration of the API resources. Select the site in the module header. The site needs the
:ref:`route enhancer <route-enhancer>`, otherwise the module shows an error message.

Backend users need access to the module (admins have it by default).

.. important::

   "Try it out" in Swagger UI sends real requests to the API of the selected site - ``POST``, ``PATCH``, ``PUT`` and
   ``DELETE`` change and delete records. The browser sends the requests with its cookies of the API domain, so
   :ref:`security <security>` expressions see the frontend or backend user logged in on that domain.

The backend Content Security Policy of the module allows requests to the domains of all sites with the t3api route
enhancer. Swagger UI does not use the online validator of swagger.io, so the URL of the specification is not sent
outside of the TYPO3 instance.
