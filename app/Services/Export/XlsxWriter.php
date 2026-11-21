<?php

namespace App\Services\Export;

/**
 * كاتب xlsx بسيط بدون مكتبات (ZipArchive): ورقة وحدة من اليمين لليسار، نصوص وأرقام،
 * دمج خلايا، عرض أعمدة، وطباعة A4 بعرض الصفحة. يكفي لجداول الأوامر المطبوعة.
 */
class XlsxWriter
{
    public const STYLE_DEFAULT = 0;
    public const STYLE_HEADER = 1;  // عنوان عمود: غامق، رمادي، حدود
    public const STYLE_CELL = 2;    // خلية جدول: حدود، توسيط
    public const STYLE_TITLE = 3;   // عنوان الورقة: غامق كبير، توسيط
    public const STYLE_BOLD = 4;    // نص غامق
    public const STYLE_CELL_TEXT = 5; // خلية جدول نصها لليمين (أسماء)

    private array $rows = [];
    private array $merges = [];
    private array $widths = [];

    public function __construct(private string $sheetName = 'Sheet1', private bool $landscape = true)
    {
        $this->sheetName = mb_substr(str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $sheetName), 0, 31);
    }

    /** @param array<int, float> $widths عرض كل عمود بالترتيب (بوحدة حرف) */
    public function setColumnWidths(array $widths): self
    {
        $this->widths = array_values($widths);

        return $this;
    }

    /**
     * يضيف صف ويرجع رقمه (يبدأ من 1).
     * الخلية: string|int|float|null، أو ['v' => قيمة, 's' => ستايل] لستايل يختلف عن ستايل الصف.
     */
    public function addRow(array $cells = [], int $style = self::STYLE_DEFAULT, ?float $height = null): int
    {
        $this->rows[] = ['cells' => array_values($cells), 'style' => $style, 'height' => $height];

        return count($this->rows);
    }

    /** دمج من عمود لعمود بصف واحد (الأعمدة تبدأ من 1) */
    public function mergeRow(int $row, int $fromColumn, int $toColumn): self
    {
        $this->merges[] = self::cellRef($fromColumn, $row) . ':' . self::cellRef($toColumn, $row);

        return $this;
    }

    public function save(string $path): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("تعذّر إنشاء ملف Excel: {$path}");
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRels());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet());
        $zip->close();
    }

    public static function cellRef(int $column, int $row): string
    {
        $letters = '';
        while ($column > 0) {
            $mod = ($column - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $column = intdiv($column - 1, 26);
        }

        return $letters . $row;
    }

    private function sheet(): string
    {
        $maxColumns = max(1, count($this->widths), ...array_map(fn ($r) => count($r['cells']), $this->rows ?: [['cells' => []]]));

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<dimension ref="A1:' . self::cellRef($maxColumns, max(1, count($this->rows))) . '"/>'
            . '<sheetViews><sheetView workbookViewId="0" rightToLeft="1"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>';

        if ($this->widths) {
            $xml .= '<cols>';
            foreach ($this->widths as $i => $width) {
                $xml .= sprintf('<col min="%d" max="%d" width="%s" customWidth="1"/>', $i + 1, $i + 1, (float) $width);
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($this->rows as $r => $row) {
            $rowNumber = $r + 1;
            $xml .= '<row r="' . $rowNumber . '"' . ($row['height'] ? ' ht="' . $row['height'] . '" customHeight="1"' : '') . '>';
            foreach ($row['cells'] as $c => $cell) {
                $value = is_array($cell) ? ($cell['v'] ?? null) : $cell;
                $style = is_array($cell) ? ($cell['s'] ?? $row['style']) : $row['style'];
                $xml .= $this->cell(self::cellRef($c + 1, $rowNumber), $value, $style);
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        if ($this->merges) {
            $xml .= '<mergeCells count="' . count($this->merges) . '">';
            foreach ($this->merges as $ref) {
                $xml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $xml .= '</mergeCells>';
        }

        return $xml
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="' . ($this->landscape ? 'landscape' : 'portrait') . '" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private function cell(string $ref, mixed $value, int $style): string
    {
        if ($value === null || $value === '') {
            return '<c r="' . $ref . '" s="' . $style . '"/>';
        }
        if (is_int($value) || is_float($value)) {
            return '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>';
        }

        return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
            . htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</t></is></c>';
    }

    private function styles(): string
    {
        $font = fn (bool $bold, int $size) => '<font>' . ($bold ? '<b/>' : '') . '<sz val="' . $size . '"/><name val="Arial"/><family val="2"/></font>';
        $center = '<alignment horizontal="center" vertical="center" wrapText="1" readingOrder="2"/>';
        $right = '<alignment horizontal="right" vertical="center" wrapText="1" readingOrder="2"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">' . $font(false, 11) . $font(true, 11) . $font(true, 14) . '</fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE6E6E6"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color auto="1"/></left><right style="thin"><color auto="1"/></right>'
            . '<top style="thin"><color auto="1"/></top><bottom style="thin"><color auto="1"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1">' . $right . '</xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $center . '</xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">' . $center . '</xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">' . $center . '</xf>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">' . $right . '</xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">' . $right . '</xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView/></bookViews>'
            . '<sheets><sheet name="' . htmlspecialchars($this->sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }
}
