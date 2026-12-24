<?php
require_once __DIR__ . '/AuthTestCase.php';

/** Title rows of the official printouts (bk_ct_band): readable whatever colour the organiser chose. */
final class DocumentColourTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/mandate.php')));
    }

    public function testBlackTextReadsOnEveryColour(): void
    {
        for ($r = 0; $r < 256; $r += 51) for ($g = 0; $g < 256; $g += 51) for ($b = 0; $b < 256; $b += 51) {
            $hex = sprintf('#%02x%02x%02x', $r, $g, $b);
            $band = bk_ct_band($hex);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $band);
            $this->assertGreaterThanOrEqual(12.0, bk_ct_contrast($band, '#000000'), "text on $hex");
            $this->assertGreaterThanOrEqual(1.25, bk_ct_contrast($band, '#ffffff'), "band of $hex on the paper");
        }
    }

    public function testInvalidColourGivesTheDefaultOne(): void
    {
        $this->assertSame(bk_ct_band(BK_CT_DEFAULT), bk_ct_band('red'));
        $this->assertSame(bk_ct_band('#AB1234'), bk_ct_band('#ab1234'));
    }

    public function testEveryDocumentIsDrawnFromTheCore(): void
    {
        foreach (bk_doc_defs() as $key => $d) {
            $this->assertArrayHasKey('draw', $d, $key);
            $this->assertArrayNotHasKey('script', $d, $key);
        }
    }
}
