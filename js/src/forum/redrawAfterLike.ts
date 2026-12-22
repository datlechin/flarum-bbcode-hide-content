import { extend } from 'flarum/common/extend';
import Post from 'flarum/common/models/Post';

// Likes are saved in the background, so without a redraw the post keeps the
// [LIKE] message until something else redraws the page.
export default function redrawAfterLike() {
  extend(Post.prototype, 'save', function (promise: Promise<unknown>, attributes: Record<string, unknown>) {
    if ('isLiked' in attributes) {
      promise.then(
        () => m.redraw(),
        () => {}
      );
    }
  });
}
