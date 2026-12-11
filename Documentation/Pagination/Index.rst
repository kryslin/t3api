.. _pagination:

===========
Pagination
===========

Collection ``GET`` operations are paginated by default. Number of items on a page, possibility to change it by the client and possibility to disable pagination by the client are configurable globally and per resource.

Pagination data is returned in ``hydra:view`` of collection response, e.g. for ``/_api/news/news?itemsPerPage=2&page=2``:

.. code-block:: json

   {
       "hydra:member": [ ... ],
       "hydra:totalItems": 6,
       "hydra:view": {
           "hydra:first": "/_api/news/news?itemsPerPage=2&page=1",
           "hydra:last": "/_api/news/news?itemsPerPage=2&page=3",
           "hydra:prev": "/_api/news/news?itemsPerPage=2&page=1",
           "hydra:next": "/_api/news/news?itemsPerPage=2&page=3",
           "hydra:pages": [
               "/_api/news/news?itemsPerPage=2&page=1",
               "/_api/news/news?itemsPerPage=2&page=2",
               "/_api/news/news?itemsPerPage=2&page=3"
           ],
           "hydra:page": 2
       },
       "hydra:search": { ... }
   }

``hydra:prev`` is skipped on the first page and ``hydra:next`` is skipped on the last page. All other query params (e.g. filters) are kept in the generated links. ``hydra:view`` is empty if pagination is disabled.

Available settings
===================

.. list-table::
   :header-rows: 1
   :widths: 30 15 55

   * - Setting
     - Default
     - Description
   * - ``enabled``
     - ``true``
     - Enables pagination on the server side. See :ref:`pagination_server-side`.
   * - ``itemsPerPage``
     - ``30``
     - Number of items returned on a single page.
   * - ``maximumItemsPerPage``
     - ``9999999``
     - Upper limit of items on a single page. Applies also to the number requested by the client.
   * - ``pageParameterName``
     - ``page``
     - Name of the query param holding the number of the requested page.
   * - ``clientEnabled``
     - ``false``
     - Allows client to enable / disable pagination with query param. See :ref:`pagination_client-side`.
   * - ``enabledParameterName``
     - ``pagination``
     - Name of the query param used by the client to enable / disable pagination.
   * - ``clientItemsPerPage``
     - ``false``
     - Allows client to change number of items per page with query param.
   * - ``itemsPerPageParameterName``
     - ``itemsPerPage``
     - Name of the query param used by the client to change number of items per page.

Global configuration
======================

Default values are kept in ``$GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination']``. They can be changed e.g. in ``ext_localconf.php`` of your extension:

.. code-block:: php

   $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination'] = array_merge(
       $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['pagination'],
       [
           'itemsPerPage' => 10,
           'maximumItemsPerPage' => 100,
       ]
   );

Keys are the argument names of ``Pagination``, an unknown key throws an exception.

Resource specific configuration
================================

Each of the settings can be overridden for a single resource with ``pagination`` argument of ``ApiResource`` attribute (object of ``SourceBroker\T3api\Attribute\Settings\Pagination``) or for a single ``GetCollection`` operation with its ``pagination`` argument. Settings which are not set are inherited from the resource and from the global configuration. Example below is the configuration used by news resource in testing instance:

.. code-block:: php

   use SourceBroker\T3api\Attribute\ApiResource;
   use SourceBroker\T3api\Attribute\Operation\GetCollection;
   use SourceBroker\T3api\Attribute\Settings\Pagination;

   #[ApiResource(
       operations: [
           new GetCollection(path: '/news/news'),
       ],
       pagination: new Pagination(
           clientEnabled: true,
           itemsPerPage: 20,
           maximumItemsPerPage: 100,
           clientItemsPerPage: true,
       ),
   )]
   class News extends \GeorgRinger\News\Domain\Model\News
   {
   }

.. admonition:: Real examples. Run "ddev restart && ddev ci 14" and try those links below.

   * | Get second page of news with 2 items per page:
     | `https://14.t3api.ddev.site/_api/news/news?itemsPerPage=2&page=2 <https://14.t3api.ddev.site/_api/news/news?itemsPerPage=2&page=2>`__
     |
   * | Get all news without pagination:
     | `https://14.t3api.ddev.site/_api/news/news?pagination=0 <https://14.t3api.ddev.site/_api/news/news?pagination=0>`__
     |

.. toctree::
   :maxdepth: 3
   :hidden:

   ServerSide/Index
   ClientSide/Index
