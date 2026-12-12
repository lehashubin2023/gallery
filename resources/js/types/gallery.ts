export type Tag = { id: number; title: string };
export type GalleryPin = {
    id: number;
    images: PinImage[];
};
export type PinImage = {
    id: number;
    position: number;
    url: string;
};
export type UploadLimits = { max_images: number; max_file_size_kb: number };
export type DraftImage = {
    key: string;
    id?: number;
    file?: File;
    url: string;
};
export type PinDetails = {
    id: number;
    title: string | null;
    date: string;
    images: PinImage[];
    tags: Tag[];
};
export type SortDirection = 'asc' | 'desc';
export type GalleryFilters = {
    tags?: (number | string)[] | null;
    search_query?: string | null;
    sort_by?: SortDirection | null;
    last?: number | string | null;
};
export type GalleryProps = {
    upload_limits: UploadLimits;
    pins: GalleryPin[];
    tags: Tag[];
    filters: GalleryFilters;
    last: number | null;
};
export type PinPage = { pins: GalleryPin[]; last: number | null };
export type PinResponse = { pin: PinDetails; tags: Tag[] };
