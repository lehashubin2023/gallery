export type Tag = { id: number; title: string };
export type GalleryImage = { id: number; minified_url: string };
export type ImageDetails = GalleryImage & {
    url?: string;
    description?: string | null;
    tags?: Tag[];
    is_grouped?: boolean;
};
export type SortDirection = 'asc' | 'desc';
export type GalleryProps = {
    images: GalleryImage[];
    tags: Tag[];
    last: number | null;
    selected_tags?: number[] | null;
    search_query?: string | null;
    sort_by?: SortDirection | null;
};
export type ImagePage = { images: GalleryImage[]; last: number | null };
