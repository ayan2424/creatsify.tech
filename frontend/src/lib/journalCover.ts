import type { PostItem } from '@/types/creatsify';

export function journalCover(post: PostItem) {
  return post.featured_image || (post.slug === 'why-we-built-cheetah-courier-software'
    ? '/assets/images/cheetah-showcase.webp?v=2'
    : '/assets/images/journal-glass.webp');
}
