<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Test\Unit\Model\Export\Cms;

use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\Data\PageSearchResultsInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page as CmsPage;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Omikron\Factfinder\Model\Config\CmsConfig;
use Omikron\Factfinder\Model\Export\Cms\Pages;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Omikron\Factfinder\Model\Export\Cms\Pages
 */
class PagesTest extends TestCase
{
    /** @var MockObject|PageRepositoryInterface */
    private MockObject $pageRepositoryMock;

    /** @var MockObject|SearchCriteriaBuilder */
    private MockObject $searchCriteriaBuilderMock;

    /** @var MockObject|CmsConfig */
    private MockObject $cmsConfigMock;

    /** @var MockObject|StoreManagerInterface */
    private MockObject $storeManagerMock;

    private Pages $pages;

    public function test_it_filters_active_pages_for_current_and_default_stores(): void
    {
        $this->cmsConfigMock->method('getCmsBlacklist')->willReturn([]);

        $appliedFilters = [];
        $this->searchCriteriaBuilderMock
            ->method('addFilter')
            ->willReturnCallback(function (string $field, $value, string $condition = 'eq') use (&$appliedFilters) {
                $appliedFilters[] = [$field, $value, $condition];
                return $this->searchCriteriaBuilderMock;
            });

        $searchCriteria = $this->createMock(SearchCriteria::class);
        $this->searchCriteriaBuilderMock->expects($this->once())->method('create')->willReturn($searchCriteria);

        $page          = $this->createMock(PageInterface::class);
        $searchResults = $this->createConfiguredMock(PageSearchResultsInterface::class, ['getItems' => [$page]]);
        $this->pageRepositoryMock->expects($this->once())
            ->method('getList')
            ->with($searchCriteria)
            ->willReturn($searchResults);

        $result = iterator_to_array($this->pages);

        $this->assertSame([$page], $result);
        $this->assertContains([PageInterface::IS_ACTIVE, CmsPage::STATUS_ENABLED, 'eq'], $appliedFilters);
        $this->assertContains(['store_id', [Store::DEFAULT_STORE_ID, 3], 'in'], $appliedFilters);
    }

    public function test_it_applies_blacklist_alongside_active_and_store_filters(): void
    {
        $blacklist = ['no-route', 'enable-cookies'];
        $this->cmsConfigMock->method('getCmsBlacklist')->willReturn($blacklist);

        $appliedFilters = [];
        $this->searchCriteriaBuilderMock
            ->method('addFilter')
            ->willReturnCallback(function (string $field, $value, string $condition = 'eq') use (&$appliedFilters) {
                $appliedFilters[] = [$field, $value, $condition];
                return $this->searchCriteriaBuilderMock;
            });

        $searchCriteria = $this->createMock(SearchCriteria::class);
        $this->searchCriteriaBuilderMock->method('create')->willReturn($searchCriteria);
        $searchResults = $this->createConfiguredMock(PageSearchResultsInterface::class, ['getItems' => []]);
        $this->pageRepositoryMock->method('getList')->willReturn($searchResults);

        iterator_to_array($this->pages);

        $this->assertContains(['identifier', $blacklist, 'nin'], $appliedFilters);
        $this->assertContains([PageInterface::IS_ACTIVE, CmsPage::STATUS_ENABLED, 'eq'], $appliedFilters);
        $this->assertContains(['store_id', [Store::DEFAULT_STORE_ID, 3], 'in'], $appliedFilters);
    }

    protected function setUp(): void
    {
        $this->pageRepositoryMock        = $this->createMock(PageRepositoryInterface::class);
        $this->searchCriteriaBuilderMock = $this->createMock(SearchCriteriaBuilder::class);
        $this->cmsConfigMock             = $this->createMock(CmsConfig::class);
        $this->storeManagerMock          = $this->createConfiguredMock(StoreManagerInterface::class, [
            'getStore' => $this->createConfiguredMock(StoreInterface::class, ['getId' => 3]),
        ]);

        $this->pages = new Pages(
            $this->pageRepositoryMock,
            $this->searchCriteriaBuilderMock,
            $this->cmsConfigMock,
            $this->storeManagerMock
        );
    }
}
