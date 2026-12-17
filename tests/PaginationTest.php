<?php

use PHPUnit\Framework\TestCase;
use Migliori\PowerLitePdo\Pagination;
use Migliori\PowerLitePdo\PaginationOptions;
use Migliori\PowerLitePdo\View\View;
use Migliori\PowerLitePdo\Db;
use DI\ContainerBuilder;

class PaginationTest extends TestCase
{
    protected Pagination $pagination;

    protected function setUp(): void
    {
        // use src\bootstrap.php to create a container and load definitions
        $containerBuilder = new ContainerBuilder();
        $containerBuilder->addDefinitions(__DIR__ . '/../src/config.php');
        $container = $containerBuilder->build();

        $this->pagination = $container->get(Pagination::class, ['recordsPerPage' => 20]);
    }

    public function testSelect()
    {
        // Set the necessary properties
        $this->pagination->setRecordsPerPage(5);
        $this->pagination->setCurrentPage(1);

        $debugMode = 'on';

        // Call the select method
        $this->pagination->select(
            'customers',
            ['first_name', 'last_name'],
            ['id >' => 5],
            [],
            $debugMode
        );

        // Assertions
        $this->assertIsInt($this->pagination->getTotalRecordsCount());
        $this->assertIsInt($this->pagination->getNumberOfPages());
        $this->assertIsInt($this->pagination->getCurrentPage());
        $this->assertIsInt($this->pagination->getRecordsPerPage());
        $this->assertIsInt($this->pagination->getCurrentNumberOfRecords());
    }

    public function testPagine()
    {
        // Set the necessary properties
        $this->pagination->setRecordsPerPage(5);
        $this->pagination->setCurrentPage(1);

        $debugMode = 'on';

        // Call the select method
        $this->pagination->select(
            'customers',
            ['first_name', 'last_name'],
            ['id >' => 5],
            [],
            $debugMode
        );

        // Call the paginate method
        $paginationHtml = $this->pagination->pagine('/products');

        // Assertions
        $this->assertIsString($paginationHtml);
    }

    /**
     * @dataProvider rewrittenUrlProvider
     */
    public function testPagineRewriteLinksKeepsQuerystringAtTheEnd(string $url, string $page1, string $page2): void
    {
        $this->assertPageLinks(['rewriteLinks' => true, 'rewriteTransition' => '/'], $url, $page1, $page2);
    }

    public static function rewrittenUrlProvider(): array
    {
        return [
            'without querystring' => ['/admin/actor', '/admin/actor', '/admin/actor/p2'],
            'with querystring' => ['/admin/actor?zz=1', '/admin/actor?zz=1', '/admin/actor/p2?zz=1'],
            'with page number and querystring' => ['/admin/actor/p3?zz=1', '/admin/actor?zz=1', '/admin/actor/p2?zz=1'],
            'former broken URL' => ['/admin/actor?zz=1/p3', '/admin/actor?zz=1', '/admin/actor/p2?zz=1'],
        ];
    }

    public function testPagineRewriteLinksWithExtensionAndQuerystring(): void
    {
        $this->assertPageLinks(
            ['rewriteLinks' => true, 'rewriteTransition' => '-', 'rewriteExtension' => '.html'],
            '/products-p3.html?a=1&b=2',
            '/products.html?a=1&amp;b=2',
            '/products-p2.html?a=1&amp;b=2'
        );
    }

    public function testPagineWithoutRewriteLinks(): void
    {
        $this->assertPageLinks(['rewriteLinks' => false], '/products?a=1&p=3', '/products?a=1', '/products?a=1&amp;p=2');
    }

    public function testPagineWithoutRewriteLinksWhenUrlStartsWithQuerystring(): void
    {
        $this->assertPageLinks(['rewriteLinks' => false], '?a=1&p=3', '?a=1', '?a=1&amp;p=2');
    }

    /**
     * @dataProvider fragmentUrlProvider
     */
    public function testPagineKeepsFragmentAtTheEnd(bool $rewriteLinks, string $url, string $page1, string $page2): void
    {
        $this->assertPageLinks(['rewriteLinks' => $rewriteLinks, 'rewriteTransition' => '/'], $url, $page1, $page2);
    }

    public static function fragmentUrlProvider(): array
    {
        return [
            'rewritten' => [true, '/a#top', '/a#top', '/a/p2#top'],
            'rewritten, page number' => [true, '/a/p3#top', '/a#top', '/a/p2#top'],
            'rewritten, querystring' => [true, '/a/p3?z=1#top', '/a?z=1#top', '/a/p2?z=1#top'],
            'rewritten, question mark in the fragment' => [true, '/a#top?x', '/a#top?x', '/a/p2#top?x'],
            'rewritten, escaped' => [true, '/a#"x', '/a#&quot;x', '/a/p2#&quot;x'],
            'not rewritten' => [false, '/a#top', '/a#top', '/a?p=2#top'],
            'not rewritten, querystring' => [false, '/a?z=1&p=3#top', '/a?z=1#top', '/a?z=1&amp;p=2#top'],
            'not rewritten, question mark in the fragment' => [false, '/a#top?x', '/a#top?x', '/a?p=2#top?x'],
            'not rewritten, escaped' => [false, '/a#"x', '/a#&quot;x', '/a?p=2#&quot;x'],
        ];
    }

    public function testGettersBeforeSelect(): void
    {
        $_GET['p'] = '7';

        $this->assertSame(0, $this->pagination->getNumberOfPages());
        $this->assertSame(0, $this->pagination->getCurrentNumberOfRecords());
        $this->assertSame(0, $this->pagination->getTotalRecordsCount());
        // the number of pages is unknown: the requested page is not bounded yet
        $this->assertSame(7, $this->pagination->getCurrentPage());
        $this->assertSame('', $this->pagination->pagine('/products'));
    }

    /**
     * @dataProvider rewriteLinksProvider
     */
    public function testPagineClosesEveryListItemOnPage2(bool $rewriteLinks): void
    {
        $this->pagination->setOptions(['rewriteLinks' => $rewriteLinks]);
        $this->pagination->setRecordsPerPage(5);
        $this->pagination->setCurrentPage(2);
        $this->pagination->select('customers', ['first_name', 'last_name']);

        $html = $this->pagination->pagine('/products');

        $this->assertStringNotContainsString('</td>', $html);
        $this->assertSame(substr_count($html, '<li '), substr_count($html, '</li>'));
    }

    public static function rewriteLinksProvider(): array
    {
        return [
            'rewritten links' => [true],
            'querystring links' => [false],
        ];
    }

    /**
     * @dataProvider urlWithLookalikePartsProvider
     */
    public function testPagineRewriteLinksOnlyRemovesTheEndOfThePath(
        string $transition,
        string $extension,
        string $url,
        string $page1,
        string $page2
    ): void {
        $options = ['rewriteLinks' => true, 'rewriteTransition' => $transition, 'rewriteExtension' => $extension];
        $this->assertPageLinks($options, $url, $page1, $page2);
    }

    public static function urlWithLookalikePartsProvider(): array
    {
        return [
            'unescaped dot of the extension' => ['-', '.html', '/guide-html', '/guide-html.html', '/guide-html-p2.html'],
            'extension inside the path' => ['-', '.html', '/a.html-b/list.html', '/a.html-b/list.html', '/a.html-b/list-p2.html'],
            'extension inside the querystring' => ['-', '.html', '/list.html?file=a.html&x=1', '/list.html?file=a.html&amp;x=1', '/list-p2.html?file=a.html&amp;x=1'],
            'page number inside the path' => ['/', '', '/shop/p3/list', '/shop/p3/list', '/shop/p3/list/p2'],
            'page number at the start of a segment' => ['/', '', '/shop/p3-shoes', '/shop/p3-shoes', '/shop/p3-shoes/p2'],
            'page number inside the querystring' => ['/', '', '/list?from=/p3&x=1', '/list?from=/p3&amp;x=1', '/list/p2?from=/p3&amp;x=1'],
            'former broken URL with extension' => ['-', '.html', '/list?zz=1-p3.html', '/list.html?zz=1', '/list-p2.html?zz=1'],
            'regex character as transition' => ['+', '', '/list+p3', '/list', '/list+p2'],
        ];
    }

    public function testPagineWithoutRewriteLinksEscapesQuerystringName(): void
    {
        $this->assertPageLinks(['rewriteLinks' => false, 'querystring' => 'p+'], '/a?pp=1', '/a?pp=1', '/a?pp=1&amp;p+=2');
    }

    /**
     * @dataProvider escapedUrlProvider
     */
    public function testPagineEscapesUrl(bool $rewriteLinks, string $url, string $page1, string $page2): void
    {
        $this->assertPageLinks(['rewriteLinks' => $rewriteLinks, 'rewriteTransition' => '/'], $url, $page1, $page2);
        $this->assertStringNotContainsString('<script', $this->pagination->pagine($url));
    }

    public static function escapedUrlProvider(): array
    {
        $raw = '"><script>alert(\'1\')</script>';
        $escaped = '&quot;&gt;&lt;script&gt;alert(&#039;1&#039;)&lt;/script&gt;';

        return [
            'HTML in the path' => [false, '/a' . $raw, '/a' . $escaped, '/a' . $escaped . '?p=2'],
            'HTML in the querystring' => [false, '/a?z=' . $raw, '/a?z=' . $escaped, '/a?z=' . $escaped . '&amp;p=2'],
            'HTML in the path, rewritten' => [true, '/a' . $raw . '?z=1', '/a' . $escaped . '?z=1', '/a' . $escaped . '/p2?z=1'],
            'HTML in the querystring, rewritten' => [true, '/a?z=' . $raw, '/a?z=' . $escaped, '/a/p2?z=' . $escaped],
            'raw ampersand' => [false, '/a?y=1&z=2', '/a?y=1&amp;z=2', '/a?y=1&amp;z=2&amp;p=2'],
            'already escaped' => [false, '/a?y=1&amp;z=2&amp;p=3', '/a?y=1&amp;z=2', '/a?y=1&amp;z=2&amp;p=2'],
            'already escaped, rewritten' => [true, '/a/p3?y=1&amp;z=2', '/a?y=1&amp;z=2', '/a/p2?y=1&amp;z=2'],
            'invalid UTF-8' => [false, "/a?z=\xE9", "/a?z=\u{FFFD}", "/a?z=\u{FFFD}&amp;p=2"],
        ];
    }

    /**
     * @dataProvider outOfRangePageProvider
     */
    public function testSelectBoundsPageFromQuerystring(string $requested, int $expected): void
    {
        $_GET['p'] = $requested;
        $this->pagination->setRecordsPerPage(5);
        $this->pagination->select('customers', ['id']);

        $expected = $expected === -1 ? $this->pagination->getNumberOfPages() : $expected;
        $this->assertSame($expected, $this->pagination->getCurrentPage());
        $this->assertFirstRecordOfPage($expected);
    }

    /**
     * @dataProvider outOfRangePageProvider
     */
    public function testSelectBoundsPageDefinedByUser(string $requested, int $expected): void
    {
        $this->pagination->setRecordsPerPage(5);
        $this->pagination->setCurrentPage((int) $requested);
        $this->pagination->select('customers', ['id']);

        $expected = $expected === -1 ? $this->pagination->getNumberOfPages() : $expected;
        $this->assertSame($expected, $this->pagination->getCurrentPage());
        $this->assertFirstRecordOfPage($expected);
    }

    private function assertFirstRecordOfPage(int $page): void
    {
        $first = $this->pagination->fetch()->id;

        $db = $this->pagination->getDb();
        $db->select('customers', ['id']);
        $ids = array_column($db->fetchAll(PDO::FETCH_ASSOC), 'id');
        $this->assertEquals($ids[($page - 1) * 5], $first);
    }

    /**
     * Requested page and expected page, -1 standing for the last one.
     */
    public static function outOfRangePageProvider(): array
    {
        return [
            'negative' => ['-5', 1],
            'zero' => ['0', 1],
            'not a number' => ['abc', 1],
            'beyond the last page' => ['9999', -1],
        ];
    }

    /**
     * @dataProvider emptyResultPageProvider
     */
    public function testSelectWithoutRecords(?int $page): void
    {
        if ($page !== null) {
            $this->pagination->setCurrentPage($page);
        }
        $this->pagination->select('customers', ['id'], ['id <' => 0]);

        $this->assertSame(0, $this->pagination->getTotalRecordsCount());
        $this->assertSame(0, $this->pagination->getNumberOfPages());
        $this->assertSame(0, $this->pagination->getCurrentNumberOfRecords());
        $this->assertSame(1, $this->pagination->getCurrentPage());
        $this->assertFalse($this->pagination->fetch());
        $this->assertSame('', $this->pagination->pagine('/products'));
    }

    public static function emptyResultPageProvider(): array
    {
        return [
            'no page requested' => [null],
            'first page' => [1],
            'beyond the last page' => [9999],
        ];
    }

    /**
     * @dataProvider invalidRecordsPerPageProvider
     */
    public function testSetRecordsPerPageBelowOne(int $recordsPerPage): void
    {
        $this->pagination->setRecordsPerPage($recordsPerPage);

        $this->assertOneRecordPerPage($this->pagination);
    }

    /**
     * @dataProvider invalidRecordsPerPageProvider
     */
    public function testConstructorRecordsPerPageBelowOne(int $recordsPerPage): void
    {
        $containerBuilder = new ContainerBuilder();
        $containerBuilder->addDefinitions(__DIR__ . '/../src/config.php');
        $container = $containerBuilder->build();

        $pagination = new Pagination(
            $container->get(Db::class),
            $container->get(PaginationOptions::class),
            $container->get(View::class),
            $recordsPerPage
        );

        $this->assertOneRecordPerPage($pagination);
    }

    public static function invalidRecordsPerPageProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-5],
        ];
    }

    private function assertOneRecordPerPage(Pagination $pagination): void
    {
        $pagination->setCurrentPage(2);
        $pagination->select('customers', ['id']);

        $this->assertGreaterThan(1, $pagination->getNumberOfPages());
        $this->assertSame($pagination->getTotalRecordsCount(), $pagination->getNumberOfPages());
        $this->assertSame(2, $pagination->getCurrentPage());
        $this->assertSame(1, $pagination->getCurrentNumberOfRecords());
        $this->assertCount(1, $pagination->fetchAll());
        $this->assertSame(1, $pagination->getRecordsPerPage());
    }

    protected function tearDown(): void
    {
        unset($_GET['p']);
    }

    /**
     * Paginates the sample customers on page 3 and checks every generated link.
     */
    private function assertPageLinks(array $options, string $url, string $page1, string $page2): void
    {
        $this->pagination->setOptions($options);
        $this->pagination->setRecordsPerPage(5);
        $this->pagination->setCurrentPage(3);
        $this->pagination->select('customers', ['first_name', 'last_name']);

        $lastPage = $this->pagination->getNumberOfPages();
        $this->assertGreaterThan(3, $lastPage);

        $html = $this->pagination->pagine($url);

        // numbered links, indexed by page number
        preg_match_all('`href="([^"]*)">([0-9]+)</a>`', $html, $numbered);
        $links = array_combine($numbered[2], $numbered[1]);
        $this->assertSame($page1, $links[1]);
        $this->assertSame($page2, $links[2]);

        // first, previous, numbered, next and last links
        $expected = [$page1, $page2, $page1, $page2];
        foreach ([4, 5, 4, $lastPage] as $page) {
            $expected[] = str_replace(['/p2', '-p2', '+p2', 'p=2', 'p+=2'], ['/p' . $page, '-p' . $page, '+p' . $page, 'p=' . $page, 'p+=' . $page], $page2);
        }
        preg_match_all('`href="(?!#")([^"]+)"`', $html, $all);
        $this->assertEqualsCanonicalizing($expected, $all[1]);
    }
}
