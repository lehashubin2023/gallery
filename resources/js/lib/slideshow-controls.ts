export function slideshowDots(count: number, current: number) {
    const active = Math.max(0, Math.min(current, count - 1));
    const start = Math.max(0, Math.min(active - 3, count - 6));
    const end = Math.min(count, start + 6);
    let leftTaper = Math.min(2, start);
    let rightTaper = end < count;

    // Keep the same visual progression for groups that fit in one dot window.
    if (count >= 5 && count <= 6) {
        leftTaper = active >= count - 2 ? 2 : 0;
        rightTaper = leftTaper === 0;
    }

    return Array.from({ length: end - start }, (_, offset) => {
        const index = start + offset;
        let size = 15;

        if (index !== active) {
            if (leftTaper && offset === 0) {
                size = leftTaper === 1 ? 11 : 8;
            } else if (leftTaper === 2 && offset === 1) {
                size = 11;
            }

            if (rightTaper && index === end - 1) {
                size = 8;
            } else if (rightTaper && index === end - 2) {
                size = 11;
            }
        }

        return { index, size };
    });
}

export function viewerControlsAt(pointerY: number, height: number) {
    const controls = pointerY < height - Math.min(64, height * 0.06);

    return {
        controls,
        hint: controls && pointerY <= Math.min(160, height * 0.2),
    };
}
