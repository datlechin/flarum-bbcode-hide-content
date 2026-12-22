import app from 'flarum/forum/app';

import addComposerButtons from './addComposerButtons';

app.initializers.add('datlechin-bbcode-hide-content', () => {
  addComposerButtons();
});
