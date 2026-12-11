.. _pagination_server-side:

===============
Server side
===============

Server side pagination is controlled with ``enabled`` setting (enabled by default). When it is enabled every collection ``GET`` response contains at most ``itemsPerPage`` items and the client chooses the page with ``page`` query param (name can be changed with ``pageParameterName``).

To disable pagination for a resource (e.g. small dictionaries which should always be returned in full) set ``enabled`` to ``false``:

.. code-block:: php

   use SourceBroker\T3api\Attribute\ApiResource;
   use SourceBroker\T3api\Attribute\Operation\GetCollection;
   use SourceBroker\T3api\Attribute\Settings\Pagination;

   #[ApiResource(
       operations: [
           new GetCollection(path: '/news/tags'),
       ],
       pagination: new Pagination(enabled: false),
   )]
   class Tag extends \GeorgRinger\News\Domain\Model\Tag
   {
   }

To change the name of the page param or the number of items on page:

.. code-block:: php

   #[ApiResource(
       ...,
       pagination: new Pagination(itemsPerPage: 12, pageParameterName: 'p'),
   )]

Now the third page is available under ``?p=3``.

.. note::

   Requesting a page beyond the last one returns an empty ``hydra:member`` list (still with correct ``hydra:totalItems``), not an error.
   An empty collection has one page (``hydra:first`` and ``hydra:last`` point to page 1).

The page number has to be an integer greater than or equal to 1. Any other value (``?page=0``, ``?page=-1``, ``?page=abc``) results in ``400 Bad Request``:

.. code-block:: json

   {
       "hydra:title": "Invalid pagination parameter",
       "hydra:description": "Parameter `page` has to be an integer greater than or equal to 1",
       "hydra:code": 1791043200
   }

.. admonition:: Real examples. Run "ddev restart && ddev ci 14" and try those links below.

   * | Get first page of news (news resource returns 20 items per page):
     | `https://14.t3api.ddev.site/_api/news/news?page=1 <https://14.t3api.ddev.site/_api/news/news?page=1>`__
     |
   * | Get page which does not exist - ``hydra:member`` is empty:
     | `https://14.t3api.ddev.site/_api/news/news?page=5 <https://14.t3api.ddev.site/_api/news/news?page=5>`__
     |
   * | Invalid page number - ``400 Bad Request``:
     | `https://14.t3api.ddev.site/_api/news/news?page=0 <https://14.t3api.ddev.site/_api/news/news?page=0>`__
     |
