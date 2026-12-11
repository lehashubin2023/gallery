import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    slideshowDots,
    viewerControlsAt,
} from '../../resources/js/lib/slideshow-controls.ts';

test('ten-photo indicators match the start, middle and end states in the design', () => {
    const expected = [
        [15, 15, 15, 15, 11, 8],
        [15, 15, 15, 15, 11, 8],
        [15, 15, 15, 15, 11, 8],
        [15, 15, 15, 15, 11, 8],
        [11, 15, 15, 15, 11, 8],
        [8, 11, 15, 15, 11, 8],
        [8, 11, 15, 15, 11, 8],
        [8, 11, 15, 15, 15, 15],
        [8, 11, 15, 15, 15, 15],
        [8, 11, 15, 15, 15, 15],
    ];
    expected.forEach((sizes, active) => {
        assert.deepEqual(
            slideshowDots(10, active).map((dot) => dot.size),
            sizes,
        );
    });
});

test('short groups keep the active dot full size and six-photo groups still taper', () => {
    assert.deepEqual(slideshowDots(0, 0), []);
    assert.deepEqual(
        slideshowDots(2, 0).map((dot) => dot.size),
        [15, 15],
    );
    assert.deepEqual(
        slideshowDots(6, 0).map((dot) => dot.size),
        [15, 15, 15, 15, 11, 8],
    );
    assert.deepEqual(
        slideshowDots(6, 5).map((dot) => dot.size),
        [8, 11, 15, 15, 15, 15],
    );
    for (let count = 1; count <= 20; count++) {
        for (let active = 0; active < count; active++) {
            const dots = slideshowDots(count, active);
            assert.equal(dots.length, Math.min(6, count));
            assert.equal(dots.find((dot) => dot.index === active)?.size, 15);
            assert.ok(dots.every((dot) => dot.index >= 0 && dot.index < count));
            assert.equal(
                new Set(dots.map((dot) => dot.index)).size,
                dots.length,
            );
        }
    }
});

test('pointer position shows navigation in the image area and the exit button at the top', () => {
    assert.deepEqual(viewerControlsAt(40, 1080), {
        controls: true,
        hint: true,
    });
    assert.deepEqual(viewerControlsAt(540, 1080), {
        controls: true,
        hint: false,
    });
    assert.deepEqual(viewerControlsAt(999, 1080), {
        controls: true,
        hint: false,
    });
    assert.deepEqual(viewerControlsAt(1060, 1080), {
        controls: false,
        hint: false,
    });
    assert.deepEqual(viewerControlsAt(400, 420), {
        controls: false,
        hint: false,
    });
    assert.deepEqual(viewerControlsAt(385, 420), {
        controls: true,
        hint: false,
    });
});
