// Preserve natural proportions, cropping only beyond the portrait/landscape limits.
export const IMAGE_RATIOS = [2 / 3, 3 / 4, 1, 4 / 3, 3 / 2] as const;

export function imageRatio(width: number, height: number): number {
    if (width <= 0 || height <= 0) {
        return 1;
    }

    const actual = width / height;

    return Math.max(
        IMAGE_RATIOS[0],
        Math.min(actual, IMAGE_RATIOS[IMAGE_RATIOS.length - 1]),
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
