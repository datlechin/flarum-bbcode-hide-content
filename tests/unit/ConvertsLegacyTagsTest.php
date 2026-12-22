<?php

/*
 * This file is part of datlechin/flarum-bbcode-hide-content.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\BBCodeHideContent\Tests\unit;

use Datlechin\BBCodeHideContent\Formatter\ConvertLegacyTags;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use s9e\TextFormatter\Unparser;

class ConvertsLegacyTagsTest extends TestCase
{
    #[Test]
    public function text_between_the_markers_becomes_the_tag(): void
    {
        $this->assertSame(
            '<r><p>Before </p><LOGIN><p><s>[LOGIN]</s>secret<e>[/LOGIN]</e></p></LOGIN><p> after</p></r>',
            (new ConvertLegacyTags())('<t><p>Before [LOGIN]secret[/LOGIN] after</p></t>')
        );
    }

    #[Test]
    public function markers_in_different_paragraphs_take_the_paragraphs_in_between(): void
    {
        $this->assertSame(
            '<r><p>x</p><LIKE><p><s>[LIKE]</s>a</p><p>b</p><p>c<e>[/LIKE]</e></p></LIKE><p>y</p></r>',
            (new ConvertLegacyTags())('<t><p>x</p><p>[LIKE]a</p><p>b</p><p>c[/LIKE]</p><p>y</p></t>')
        );
    }

    #[Test]
    public function tags_inside_tags_are_both_converted(): void
    {
        $xml = (new ConvertLegacyTags())('<t><p>[LOGIN]a [REPLY]b[/REPLY][/LOGIN]</p></t>');

        $this->assertStringContainsString('<LOGIN>', $xml);
        $this->assertStringContainsString('<REPLY><p><s>[REPLY]</s>b<e>[/REPLY]</e></p></REPLY>', $xml);
    }

    #[Test]
    public function the_tag_name_is_matched_in_any_case(): void
    {
        $this->assertSame(
            '<r><LOGIN><p><s>[login]</s>x<e>[/Login]</e></p></LOGIN></r>',
            (new ConvertLegacyTags())('<t><p>[login]x[/Login]</p></t>')
        );
    }

    #[Test]
    public function formatting_and_characters_outside_the_bmp_are_kept(): void
    {
        $this->assertSame(
            '<r><LOGIN><p><s>[LOGIN]</s><STRONG><s>**</s>é<e>**</e></STRONG> &#128512;<e>[/LOGIN]</e></p></LOGIN></r>',
            (new ConvertLegacyTags())('<r><p>[LOGIN]<STRONG><s>**</s>é<e>**</e></STRONG> &#128512;[/LOGIN]</p></r>')
        );
    }

    #[Test]
    #[TestWith(['<r><p><C><s>`</s>[LOGIN]code[/LOGIN]<e>`</e></C></p></r>'])]
    #[TestWith(['<t><p>[LOGIN]never closed</p></t>'])]
    #[TestWith(['<t><p>[/LOGIN]closed before[LOGIN]</p></t>'])]
    #[TestWith(['<t><p>[LOGIN]x[/LIKE]</p></t>'])]
    #[TestWith(['<r><LOGIN><s>[LOGIN]</s><p>already a tag</p><e>[/LOGIN]</e></LOGIN></r>'])]
    #[TestWith(['<t><p>Nothing to see</p></t>'])]
    public function anything_else_is_left_alone(string $xml): void
    {
        $this->assertSame($xml, (new ConvertLegacyTags())($xml));
    }

    #[Test]
    public function the_source_unparses_to_what_the_author_wrote(): void
    {
        $xml = "<t><p>a [LOGIN]x<br/>\ny[/LOGIN] b</p>\n\n<p>[LIKE]c</p>\n\n<p>d[/LIKE]</p></t>";

        $this->assertSame(Unparser::unparse($xml), Unparser::unparse((new ConvertLegacyTags())($xml)));
    }

    #[Test]
    public function converting_twice_changes_nothing_more(): void
    {
        $once = (new ConvertLegacyTags())('<t><p>[LOGIN]x[/LOGIN]</p></t>');

        $this->assertSame($once, (new ConvertLegacyTags())($once));
    }
}
