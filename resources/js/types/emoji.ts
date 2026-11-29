export type EmojiItem = {
    emoji: string;
    name: string;
    keywords: string;
};

export type EmojiCategory = {
    name: string;
    icon: string;
    emojis: EmojiItem[];
};
