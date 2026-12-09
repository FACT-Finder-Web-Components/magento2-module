<?php

declare(strict_types=1);

namespace Omikron\Factfinder\Test\Unit\Model\Export\Category;

use Magento\Catalog\Api\CategoryListInterface;
use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Omikron\Factfinder\Model\Export\Category\Categories;
use Omikron\Factfinder\Test\TestHelper;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Omikron\Factfinder\Model\Export\Category\Categories
 */
class CategoriesTest extends TestCase
{
    private const DEFAULT_CATEGORY_ID = 2;

    /** @var MockObject|StoreManagerInterface */
    private MockObject $storeManagerMock;

    /** @var MockObject|CategoryListInterface */
    private MockObject $categoryListMock;

    /** @var MockObject|SearchCriteriaBuilder */
    private MockObject $searchCriteriaBuilderMock;

    private Categories $categories;

    public function test_is_iterable(): void
    {
        $this->assertTrue(is_iterable($this->categories));
    }

    public function test_it_filters_active_descendants_of_store_root_category(): void
    {
        $appliedFilters = [];
        $this->searchCriteriaBuilderMock
            ->expects($this->exactly(3))
            ->method('addFilter')
            ->willReturnCallback(function (string $field, $value, string $condition = 'eq') use (&$appliedFilters) {
                $appliedFilters[] = [$field, $value, $condition];
                return $this->searchCriteriaBuilderMock;
            });

        TestHelper::invokeMethod($this->categories, 'getCriteria');

        $this->assertSame(
            [
                ['entity_id', [Category::TREE_ROOT_ID, self::DEFAULT_CATEGORY_ID], 'nin'],
                [CategoryInterface::KEY_IS_ACTIVE, 1, 'eq'],
                [CategoryInterface::KEY_PATH, '1/2/%', 'like'],
            ],
            $appliedFilters
        );
    }

    public function test_it_scopes_path_prefix_to_requested_store_root_category(): void
    {
        $storeManager = $this->createConfiguredMock(StoreManagerInterface::class, [
            'getStore' => $this->createConfiguredMock(Store::class, ['getRootCategoryId' => 15]),
        ]);
        $appliedFilters = [];
        $builder        = $this->createMock(SearchCriteriaBuilder::class);
        $builder->method('addFilter')->willReturnCallback(
            function (string $field, $value, string $condition = 'eq') use (&$appliedFilters, $builder) {
                $appliedFilters[] = [$field, $value, $condition];
                return $builder;
            }
        );

        $categories = new Categories($builder, $storeManager, $this->categoryListMock);
        TestHelper::invokeMethod($categories, 'getCriteria');

        $this->assertContains([CategoryInterface::KEY_PATH, '1/15/%', 'like'], $appliedFilters);
        $this->assertContains([CategoryInterface::KEY_IS_ACTIVE, 1, 'eq'], $appliedFilters);
    }

    protected function setUp(): void
    {
        $this->categoryListMock = $this->createMock(CategoryListInterface::class);
        $this->storeManagerMock = $this->createConfiguredMock(StoreManagerInterface::class, [
            'getStore' => $this->createConfiguredMock(
                Store::class,
                ['getRootCategoryId' => self::DEFAULT_CATEGORY_ID]
            )
        ]);

        $this->searchCriteriaBuilderMock = $this->createMock(SearchCriteriaBuilder::class);

        $this->categories = new Categories(
            $this->searchCriteriaBuilderMock,
            $this->storeManagerMock,
            $this->categoryListMock
        );
    }
}
