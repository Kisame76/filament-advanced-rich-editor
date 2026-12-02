<?php

declare(strict_types=1);

use Kisame76\FilamentAdvancedRichEditor\RichEditor\Icons;
use Kisame76\FilamentAdvancedRichEditor\RichEditor\ToolbarDropdown;

it('parks the rarely used tools in a dropdown at the end of the toolbar', function (): void {
    // The end of the aligned groups, not of the whole bar: what the menu holds are tools
    // for the text, so it travels with them rather than with the pinned corner.
    expect(array_slice(toolbarGroupsShape(editor()->getFlowToolbarButtons()), -1))->toBe([
        ['dropdown:subscript,superscript,code,codeBlock,blockquote,clearFormatting,horizontalRule,pageBreak,footnote,details,emoji,characters,lock'],
    ]);
});

it('fills the dropdown with the tools most documents never need', function (): void {
    // Every one of them is a stock Filament tool, so they resolve without the package
    // registering anything of its own.
    expect(resolvedButtonNames(toolbarDropdown(editor(), 'subscript')))->toBe([
        'subscript', 'superscript', 'code', 'codeBlock', 'blockquote', 'clearFormatting', 'horizontalRule', 'details',
        // The package's own two, and the only ones shipped in the list. They sit together
        // because they do the same job - a character the keyboard cannot type - and the
        // popup behind them is literally the same one. The two direction tools are
        // registered but left out; see TextDirectionTest.
        'emoji', 'characters',
    ]);
});

it('offers the page break beside the horizontal rule once a field has it', function (): void {
    // Listed whether or not the field has it, like `lock`, and resolved away while it is
    // off - which is the test above.
    expect(resolvedButtonNames(toolbarDropdown(editor()->pageBreak(), 'subscript')))
        ->toContain('horizontalRule', 'pageBreak')
        ->and(array_search('pageBreak', resolvedButtonNames(toolbarDropdown(editor()->pageBreak(), 'subscript')), strict: true))
        ->toBe(array_search('horizontalRule', resolvedButtonNames(toolbarDropdown(editor()->pageBreak(), 'subscript')), strict: true) + 1);
});

it('offers a footnote after the page break once a field has it', function (): void {
    // Listed whether or not the field has it, and resolved away while it is off.
    $names = resolvedButtonNames(toolbarDropdown(editor()->footnotes(), 'subscript'));

    expect($names)->toContain('footnote')
        ->and($names)->not->toContain('pageBreak')
        ->and(array_search('footnote', $names, strict: true))->toBe(array_search('horizontalRule', $names, strict: true) + 1)
        ->and(resolvedButtonNames(toolbarDropdown(editor()->footnotes()->pageBreak(), 'subscript')))->toContain('horizontalRule', 'pageBreak', 'footnote');
});

it('lets a field and the config file say what goes in there', function (): void {
    expect(resolvedButtonNames(toolbarDropdown(editor()->moreTools(['code', 'highlight']), 'code')))
        ->toBe(['code', 'highlight']);

    config()->set('filament-advanced-rich-editor.more', ['horizontalRule']);

    expect(resolvedButtonNames(toolbarDropdown(editor(), 'horizontalRule')))->toBe(['horizontalRule']);
});

it('leaves the button out entirely when there is nothing to put in it', function (): void {
    // An empty dropdown would be a trigger that opens onto nothing.
    expect(toolbarGroup(editor()->moreTools([]), 'fullscreen'))->toBe([toolsShape(), 'fullscreen']);
});

it('keeps the three dots on the trigger whatever the caret sits in', function (): void {
    $html = ToolbarDropdown::more(['subscript', 'superscript'])->resolve(editor()->getTools())->toEmbeddedHtml();

    // Filament's own dropdowns swap the trigger for the active option - which is what makes
    // the alignment trigger follow the caret - and an overflow menu must not: the dots are
    // the way back to it. The trigger still lights up while one of its tools is on.
    expect($html)->toContain('fi-active')
        ->and($html)->not->toContain('(() =>');
});

it('draws the trigger with the ellipsis', function (): void {
    expect(Icons::get('more'))->toBe('heroicon-o-ellipsis-horizontal')
        ->and(toolbarDropdown(editor(), 'subscript')->getIcon())->toBe('heroicon-o-ellipsis-horizontal');
});

it('names the dropdown after what it holds', function (): void {
    expect(toolbarDropdown(editor(), 'subscript')->getName())->toBe('More');
});
