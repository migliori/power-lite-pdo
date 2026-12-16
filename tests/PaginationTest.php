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
            $expected[] = str_replace(['/p2', '-p2', 'p=2'], ['/p' . $page, '-p' . $page, 'p=' . $page], $page2);
        }
        preg_match_all('`href="(?!#")([^"]+)"`', $html, $all);
        $this->assertEqualsCanonicalizing($expected, $all[1]);
    }
}
