.. _serialization_metadata:

=========
Metadata
=========

Serializer metadata of a class (which properties are serialized, their names, types and groups) is built by
**metadata readers** and passed to JMS serializer. Built-in readers:

============================ ========= ===================================================================================
Reader                       Priority  Source
============================ ========= ===================================================================================
``YamlMetadataReader``       ``200``   :ref:`YAML metadata <serialization_yaml-metadata>` of registered directories and
                                       ``Configuration/T3api/Serialization/`` of loaded extensions
``AttributeMetadataReader``  ``100``   t3api attributes (``#[Groups]``, ``#[SerializedName]`` etc.), types missing in
                                       attributes are read from PHP types and PHPDoc of the class
============================ ========= ===================================================================================

Metadata of all readers is merged (``array_replace_recursive``), metadata of a reader with higher priority overrides
metadata of readers with lower priority - so YAML overrides attributes. The result has the format of
`JMS serializer YAML metadata <https://jmsyst.com/libs/serializer/master/reference/yml_reference>`__ and is
passed to JMS serializer in memory, every class of a class hierarchy separately.

.. _serialization_metadata_cache:

Cache
=====

Metadata is built only when it is missing in the cache ``t3api_serializer_metadata`` (group ``system``), by default
PHP files in :file:`var/cache/code/t3api_serializer_metadata/`. The cache is flushed by every way of flushing system
caches: "Flush all caches" and "Flush system caches" in the backend, ``vendor/bin/typo3 cache:flush`` and "Flush TYPO3
and PHP Cache" in the Install Tool. Flush system caches after changes of attributes or YAML files in production.

In ``Development`` application context metadata cached for a class is built again when one of the files it depends on
changes: files of the class, its parents and traits, YAML files of the class and directories of YAML files (a new YAML
file changes the modification time of its directory). Only a new ``Configuration/T3api/Serialization/`` directory of an
extension, which did not have it before, requires flushing system caches.

Metadata loaded from the cache is kept in memory until the end of the request. In long running PHP processes (worker
mode, not supported by TYPO3 core) changes are not detected until the process is restarted.

The cache can be configured like any cache of TYPO3, e.g. in :file:`config/system/additional.php`. Backends which can
not store PHP code (database, Redis etc.) need ``VariableFrontend``. Keep group ``system``, so the cache is flushed
with system caches:

.. code-block:: php

   $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['t3api_serializer_metadata'] = [
       'frontend' => \TYPO3\CMS\Core\Cache\Frontend\VariableFrontend::class,
       'backend' => \TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend::class,
       'groups' => ['system'],
   ];

.. _serialization_metadata_command:

Showing metadata of a class
===========================

Command ``t3api:serializer:metadata`` shows metadata of a class and its parents, as built by all metadata readers:

.. code-block:: bash

   vendor/bin/typo3 t3api:serializer:metadata 'GeorgRinger\News\Domain\Model\News'

Without a class, the class is chosen from domain models of loaded extensions and classes of YAML metadata - type a part
of the name and use arrow keys, Tab or the number from the list. Options:

- ``--readers`` - metadata of every reader instead of merged metadata, the reader with the highest priority first.
- ``--resources`` - files and directories the metadata depends on (see :ref:`serialization_metadata_cache`).

YAML is colored in a terminal and plain when the output is redirected, e.g. to a file.

.. tip::

   Put the class name in single quotes, so the shell does not remove the backslashes. Commands run with
   ``ddev exec`` are passed to another shell, so quote the whole command:

   .. code-block:: bash

      ddev exec "vendor/bin/typo3 t3api:serializer:metadata 'GeorgRinger\News\Domain\Model\News'"

.. _serialization_metadata_readers:

Custom metadata readers
=======================

Other sources of metadata are added with classes implementing ``SourceBroker\T3api\Serializer\Metadata\MetadataReaderInterface``.
They are registered automatically (``autoconfigure`` in :file:`Configuration/Services.yaml` of the extension), the
priority is set with ``#[AsTaggedItem]``. ``read()`` returns metadata of the class in the format of JMS serializer YAML
metadata (without the class name as top level key), ``getResources()`` the files and directories the metadata depends
on, used in ``Development`` context.

Example - properties named ``password`` are neither returned in responses nor set from request bodies, also when YAML
metadata includes them (priority higher than ``200``):

.. code-block:: php

   use SourceBroker\T3api\Serializer\Metadata\MetadataReaderInterface;
   use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

   #[AsTaggedItem(priority: 300)]
   final class ExcludePasswordMetadataReader implements MetadataReaderInterface
   {
       public function read(\ReflectionClass $class): array
       {
           return $class->hasProperty('password') ? ['properties' => ['password' => ['exclude' => true]]] : [];
       }

       public function getResources(\ReflectionClass $class): array
       {
           return [];
       }
   }

A built-in reader is disabled with ``autoconfigure: false`` in :file:`Configuration/Services.yaml` of your extension:

.. code-block:: yaml

   services:
     SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader:
       autoconfigure: false

.. warning::

   ``YamlMetadataReader`` reads also metadata delivered by t3api (``EXT:t3api/Resources/Private/Serializer/Metadata``)
   for exceptions, files, ``ObjectStorage`` and collection responses. Without it, these classes are serialized with
   all their properties - replace the reader with your own (e.g. extending it) instead of only disabling it.

Use ``t3api:serializer:metadata --readers`` to check the metadata of your reader.
