.. _filtering:

=========
Filtering
=========

Filters gives possibility to customize SQL query used to receive results in ``GET`` collection operation. Information about filters available for operation are returned inside ``hydra:search`` section in response body. To register filter for resource it is needed to add appropriate attribute:

.. code-block:: php

    #[ApiResource(
        operations: [
            new GetCollection(
                path: '/news/news',
                normalizationContext: ['groups' => ['api_get_collection_t3apinews_news']],
            ),
            new Post(path: '/news/news', normalizationContext: ['groups' => ['api_post_item_t3apinews_news']]),
            new Get(path: '/news/news/{id}', normalizationContext: ['groups' => ['api_get_item_t3apinews_news']]),
            new Patch(path: '/news/news/{id}', normalizationContext: ['groups' => ['api_patch_item_t3apinews_news']]),
            new Put(path: '/news/news/{id}', normalizationContext: ['groups' => ['api_put_item_t3apinews_news']]),
            new Delete(path: '/news/news/{id}'),
        ],
        pagination: new Pagination(
            clientEnabled: true,
            itemsPerPage: 20,
            maximumItemsPerPage: 100,
            clientItemsPerPage: true,
        ),
        persistence: new Persistence(storagePid: '3,6', recursive: 1),
    )]
    #[ApiFilter(OrderFilter::class, properties: ['uid', 'title', 'datetime'])]
    #[ApiFilter(BooleanFilter::class, properties: ['istopnews'])]
    #[ApiFilter(UidFilter::class, properties: ['uid'])]
    #[ApiFilter(
        RangeFilter::class,
        properties: [
            'datetime' => 'datetime',
        ],
    )]
    #[ApiFilter(NumericFilter::class, properties: ['pid'])]
    #[ApiFilter(
        SearchFilter::class,
        properties: [
            'title' => 'partial',
            'alternativeTitle' => 'partial',
            'bodytext' => 'partial',
            'tags.title' => 'partial',
        ],
        arguments: [
            'parameterName' => 'search',
        ],
    )]
    class News extends \GeorgRinger\News\Domain\Model\News
    {
    }

``persistence.storagePid`` limits records of collection operations only. Item operations (``/{id}``) load a record from any page, see :ref:`storage pages <security_storage-pid>`.

It is possible to configure filters only for whole resource. That means filters are available for all ``GET`` collection operations within this resource. It is not possible (yet) to configure filters only for specific operations.
There are few build-in filters. See the next pages.

.. toctree::
   :maxdepth: 3
   :hidden:

   BuiltinFilters/Index
   CustomFilters/Index
   OrderedUidsFilter/Index
   SqlInOperator/Index
   SqlOrOperator/Index

