.. _operations_customizing-operation-handler:

Customizing operation handler
===============================

Sometimes predefined operations may not be enough to handle all use cases. In fact build-in endpoints supports *CRUD* on Extbase entities. If you would like to create something more complex then you need to utilize custom operation handlers.

As name suggests, "operation handlers" determines how specific request is processed. T3api dispatcher checks if there is handler matching current request and executes it.

Every handler has to implement interface ``\SourceBroker\T3api\OperationHandler\OperationHandlerInterface``. A class implementing it is registered automatically, when it is a service of your extension with ``autoconfigure: true`` (the default of :file:`Configuration/Services.yaml` of an extension, see :ref:`operations_customizing-operation-handler_services`). The priority is set with the ``#[AsTaggedItem]`` attribute of Symfony:

.. code-block:: php
   :caption: EXT:extension/Classes/OperationHandler/MyCustomOperationHandler.php

   use SourceBroker\T3api\OperationHandler\ItemGetOperationHandler;
   use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

   #[AsTaggedItem(priority: 100)]
   class MyCustomOperationHandler extends ItemGetOperationHandler
   {
       // ...
   }

Priority is needed because there may be multiple handlers which supports current request. Higher priority means that handler wins and will be executed. Only one handler will be executed for every request. A handler without ``#[AsTaggedItem]`` has priority ``0``. Most of build-in handlers have negative priorities (``-500``, ``FileUploadOperationHandler`` ``-400``, handlers returning ``405 Method Not Allowed`` ``-9999``), so it is suggested to use priority higher than 0 in custom handlers.

.. important::

   At the moment there is one exception in core when build-in handler should be executed before any other: ``\SourceBroker\T3api\OperationHandler\OptionsOperationHandler`` (priority ``10500``). This is a handler used for preflight requests (`OPTIONS`) and it handles request according to :ref:`CORS configuration <cors>`. We do not exclude case of other core handlers which should be executed before the custom ones. All of them will have priority higher than 10000. **It means suggested priority for custom handlers is higher than 0 and lower than 10000.**

``OperationHandlerInterface`` forces handler class to contain two methods:

* ``supports`` - Basing on input arguments method takes a decision if current class can handle the operation and return boolean value (``true`` - supports; ``false`` - does not support). It is called for every request until a handler supports it, so keep it fast. Accepts arguments:
   * `$operation` (``\SourceBroker\T3api\Domain\Model\OperationInterface``).
   * `$request` (``\Symfony\Component\HttpFoundation\Request``).

* ``handle`` - Contains code responsible for handling operation. Executed only when ``supports`` returns ``true``. Accepts arguments:
   * `$operation` (``\SourceBroker\T3api\Domain\Model\OperationInterface``).
   * `$request` (``\Symfony\Component\HttpFoundation\Request``).
   * `$route` (``array``) - Array with route parameters (e.g. ``$route['id']`` inside single items operations which uses ``{id}`` in URL).
   * `&$response` (``\Psr\Http\Message\ResponseInterface``) - *reference* to response.

Handlers are services, so both methods can use services injected into the constructor.

.. note::

   Please keep in mind that ``$response`` parameter of ``handle`` method is **reference**. It is needed to make it possible to customize response inside operation handler since response object is immutable. It means that new ``ResponseInterface`` object has to be write to ``$response`` variable to really affect the server response. For example, if you would like to change the status code you should use such code inside your handler:

   .. code-block:: php

      $response = $response ? $response->withStatus(201) : $response;

It is useful and advised (but not required) to extend existing abstract classes when creating custom handlers:

* ``\SourceBroker\T3api\OperationHandler\AbstractCollectionOperationHandler`` when creating custom collection operation handler.
* ``\SourceBroker\T3api\OperationHandler\AbstractItemOperationHandler`` when creating custom item operation handler.
* ``\SourceBroker\T3api\OperationHandler\AbstractOperationHandler`` or at least common abstract operation handler which contain bunch of useful things which may be needed in your custom handler (like deserialization process, injecting services or getting appropriate repository for current operation).

Even better to extend any of already existing operations if that is possible:

* ``\SourceBroker\T3api\OperationHandler\CollectionGetOperationHandler``
* ``\SourceBroker\T3api\OperationHandler\CollectionPostOperationHandler``
* ``\SourceBroker\T3api\OperationHandler\FileUploadOperationHandler``
* ``\SourceBroker\T3api\OperationHandler\ItemDeleteOperationHandler``
* ``\SourceBroker\T3api\OperationHandler\ItemGetOperationHandler``
* ``\SourceBroker\T3api\OperationHandler\ItemPatchOperationHandler``
* ``\SourceBroker\T3api\OperationHandler\ItemPutOperationHandler``

.. _operations_customizing-operation-handler_services:

Services of other extensions
++++++++++++++++++++++++++++

Handlers, processors, filters and other extensions of t3api are found by the dependency injection container. Classes
of your extension are services when :file:`Configuration/Services.yaml` of the extension loads them, e.g.:

.. code-block:: yaml
   :caption: EXT:extension/Configuration/Services.yaml

   services:
     _defaults:
       autowire: true
       autoconfigure: true
       public: false

     Vendor\Extension\:
       resource: '../Classes/*'

Flush the cache of the dependency injection container (*Maintenance > Flush TYPO3 and PHP Cache*) after adding a
handler.

A built-in handler can be disabled by defining it in :file:`Configuration/Services.yaml` of your extension without
autoconfiguration, so it is not registered as an operation handler:

.. code-block:: yaml

   SourceBroker\T3api\OperationHandler\ItemDeleteOperationHandler:
     autoconfigure: false

Example
+++++++++

Example of declaration and usage of custom operation handler can be found in :ref:`current user endpoint use case <use-cases_current-user-endpoint>`.
