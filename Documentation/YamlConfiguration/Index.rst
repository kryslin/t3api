.. _yaml-configuration:

==================
YAML configuration
==================

API resources can be configured in YAML files instead of PHP attributes. It is useful for classes you can not change,
e.g. models of other extensions, and for projects which keep configuration out of PHP classes.

API resources
=============

t3api reads all ``*.yaml`` and ``*.yml`` files from ``Configuration/T3api/Resources/`` of every loaded extension.
Top level key is the fully qualified class name, the options are the same as of the
:ref:`ApiResource attribute <getting-started_attributes>`:

.. code-block:: yaml
   :caption: EXT:my_ext/Configuration/T3api/Resources/Item.yaml

   Vendor\MyExt\Domain\Model\Item:
     operations:
       - type: GetCollection
         path: /items
         normalizationContext:
           groups: [api_item]
       - type: Get
         path: /items/{id}
         normalizationContext:
           groups: [api_item]
     pagination:
       itemsPerPage: 20
     filters:
       - filterClass: SourceBroker\T3api\Filter\SearchFilter
         properties:
           title: partial
       - filterClass: SourceBroker\T3api\Filter\OrderFilter
         properties: [title, datetime]
     cascade:
       tags: [persist]

The same resource configured with attributes:

.. code-block:: php

   use SourceBroker\T3api\Attribute\ApiFilter;
   use SourceBroker\T3api\Attribute\ApiResource;
   use SourceBroker\T3api\Attribute\Operation\Get;
   use SourceBroker\T3api\Attribute\Operation\GetCollection;
   use SourceBroker\T3api\Attribute\ORM\Cascade;
   use SourceBroker\T3api\Attribute\Settings\Pagination;
   use SourceBroker\T3api\Filter\OrderFilter;
   use SourceBroker\T3api\Filter\SearchFilter;

   #[ApiResource(
       operations: [
           new GetCollection(path: '/items', normalizationContext: ['groups' => ['api_item']]),
           new Get(path: '/items/{id}', normalizationContext: ['groups' => ['api_item']]),
       ],
       pagination: new Pagination(itemsPerPage: 20),
   )]
   #[ApiFilter(SearchFilter::class, properties: ['title' => 'partial'])]
   #[ApiFilter(OrderFilter::class, properties: ['title', 'datetime'])]
   class Item extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
   {
       #[Cascade('persist')]
       protected ObjectStorage $tags;
   }

Options of a class:

- ``operations`` - list of operations, each with ``type`` (``GetCollection``, ``Get``, ``Post``, ``Put``, ``Patch``,
  ``Delete``, or a fully qualified class name of an operation) and the arguments of its class, see :ref:`operations`.
- ``pagination``, ``cache``, ``cacheInvalidation``, ``persistence``, ``upload`` - settings of the resource with the
  arguments of the settings classes, see :ref:`pagination`, :ref:`response-cache` and other chapters. Settings of an
  operation are keys of the operation, e.g. ``cache: {lifetime: 60}``.
- ``filters`` - list of :ref:`filters <filtering>`, each with ``filterClass`` and optional ``strategy``,
  ``properties`` and ``arguments``, the same as arguments of ``ApiFilter`` attribute.
- ``cascade`` - :ref:`cascade persistence <handling_cascade_persistence>` by property name. It applies to properties
  declared in the configured class.

Rules:

- A class can be configured only once - in YAML or with ``ApiResource`` attribute. Both result in an exception.
  Filters and cascade from YAML are merged with attributes of the class.
- A class configured in two YAML files results in an exception.
- Unknown options, a value of a wrong type and an unknown operation ``type`` result in an exception with the file,
  the class and the path of the key (e.g. ``operations.1.cache``), to find typos early.
- Classes which do not exist or do not extend ``\TYPO3\CMS\Extbase\DomainObject\AbstractDomainObject`` are skipped,
  so an extension can configure models of an optional extension.

.. _yaml-configuration_serialization:

Serialization
=============

Serializer metadata is read from ``*.yaml`` and ``*.yml`` files in ``Configuration/T3api/Serialization/`` of every
loaded extension. The format is described in :ref:`serialization_yaml-metadata`:

.. code-block:: yaml
   :caption: EXT:my_ext/Configuration/T3api/Serialization/Item.yaml

   Vendor\MyExt\Domain\Model\Item:
     properties:
       title:
         groups: [api_item]
       tags:
         groups: [api_item]

.. note::

   Configuration is cached. After changing YAML files flush system caches ("Flush all caches" in backend).
