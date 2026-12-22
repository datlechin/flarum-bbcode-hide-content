import app from 'flarum/forum/app';

import addComposerButtons from './addComposerButtons';
import redrawAfterLike from './redrawAfterLike';

app.initializers.add('datlechin-bbcode-hide-content', () => {
  addComposerButtons();
  redrawAfterLike();
});
