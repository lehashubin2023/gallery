import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    imageRatio,
    IMAGE_RATIOS,
    masonryLayout,
} from '../../resources/js/lib/gallery-layout.ts';

test('images retain natural proportions and clamp only beyond the limits', () => {
    assert.equal(imageRatio(10000, 1), 3 / 2);
    assert.equal(imageRatio(1, 10000), 2 / 3);
    assert.equal(imageRatio(0, 0), 1);

    for (const [width, height] of [
        [1200, 900],
        [900, 1200],
        [1200, 800],
        [800, 1200],
        [1000, 1000],
        [1000, 900],
        [900, 1000],
        [1400, 1000],
        [700, 1000],
    ]) {
        assert.equal(imageRatio(width, height), width / height);
    }
});

test('mixed frames preserve ratios, gutters and container bounds at every breakpoint', () => {
    const ratios = Array.from(
        { length: 60 },
        (_, index) => IMAGE_RATIOS[index % IMAGE_RATIOS.length],
    );

    for (const [width, columns, gap] of [
        [288, 1, 16],
        [705, 2, 16],
        [1010, 3, 20],
        [1804, 4, 20],
    ]) {
        const layout = masonryLayout(ratios, width, columns, gap);
        layout.items.forEach((card, index) => {
            assert.ok(
                Math.abs(card.width / card.height - ratios[index]) < 0.00001,
            );
            assert.ok(card.left >= 0 && card.top >= 0);
            assert.ok(card.left + card.width <= width + 0.00001);
            assert.ok(card.top + card.height <= layout.height + 0.00001);

            for (const other of layout.items.slice(index + 1)) {
                const separated =
                    card.left + card.width + gap <= other.left + 0.00001 ||
                    other.left + other.width + gap <= card.left + 0.00001 ||
                    card.top + card.height + gap <= other.top + 0.00001 ||
                    other.top + other.height + gap <= card.top + 0.00001;
                assert.ok(
                    separated,
                    `Cards overlap or lose their gutter in ${columns} columns`,
                );
            }
        });
    }
});

test('appending a page does not move previously positioned cards', () => {
    const ratios = [...IMAGE_RATIOS, ...IMAGE_RATIOS, ...IMAGE_RATIOS];
    const before = masonryLayout(ratios.slice(0, 12), 1804, 4, 20);
    const after = masonryLayout(ratios, 1804, 4, 20);
    assert.deepEqual(after.items.slice(0, 12), before.items);
    assert.ok(after.height >= before.height);
    assert.deepEqual(masonryLayout([], 1804, 4, 20), { items: [], height: 0 });
});
