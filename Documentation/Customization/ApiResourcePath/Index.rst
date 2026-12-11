.. _customization_api-resource-path:

Api Resource Path
=================

By default t3api will search for API Resource classes in
:folder:`Classes/Domain/Model/*.php` of currently loaded extensions. This behaviour
is defined in :class:`LoadedExtensionsDomainModelApiResourcePathProvider`.

To add more paths, create a provider implementing ``\SourceBroker\T3api\Provider\ApiResourcePath\ApiResourcePathProvider``.
It is registered automatically, when it is a service of your extension (see
:ref:`operations_customizing-operation-handler_services`).

To replace the built-in provider, disable it in :file:`Configuration/Services.yaml` of your extension:

.. code-block:: yaml

   SourceBroker\T3api\Provider\ApiResourcePath\LoadedExtensionsDomainModelApiResourcePathProvider:
     autoconfigure: false
