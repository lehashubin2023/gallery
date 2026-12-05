// Use a small set of frames; object-fit crops thumbnails without altering originals.
export const IMAGE_RATIOS = [2 / 3, 3 / 4, 1, 4 / 3, 3 / 2] as const;

export function imageRatio(width: number, height: number): number {
    if (width <= 0 || height <= 0) {
        return 1;
    }

    const actual = width / height;

    return IMAGE_RATIOS.reduce((closest, ratio) =>
        Math.abs(Math.log(actual / ratio)) <
        Math.abs(Math.log(actual / closest))
            ? ratio
            : closest,
    );
}

export function masonryLayout(
    ratios: number[],
    width: number,
    columns: number,
    gap: number,
) {
    const cardWidth = Math.max(0, (width - gap * (columns - 1)) / columns);
    const heights = Array<number>(columns).fill(0);
    const items = ratios.map((ratio) => {
        const column = heights.indexOf(Math.min(...heights));
        const top = heights[column];
        const height = cardWidth / ratio;
        heights[column] += height + gap;

        return {
            left: column * (cardWidth + gap),
            top,
            width: cardWidth,
            height,
        };
    });

    return {
        items,
        height: Math.max(0, ...heights) - (ratios.length ? gap : 0),
    };
}
