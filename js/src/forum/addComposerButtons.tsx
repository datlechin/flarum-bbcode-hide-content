import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import TextEditor from 'flarum/common/components/TextEditor';
import TextEditorButton from 'flarum/common/components/TextEditorButton';
import type ComposerState from 'flarum/forum/states/ComposerState';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';

const buttons = [
  { tag: 'LOGIN', icon: 'fas fa-sign-in-alt', tooltip: 'hide_login_tooltip' },
  { tag: 'LIKE', icon: 'fas fa-thumbs-up', tooltip: 'hide_like_tooltip', extension: 'flarum-likes' },
  { tag: 'REPLY', icon: 'fas fa-reply', tooltip: 'hide_reply_tooltip', extension: 'flarum-mentions' },
];

function wrapSelection(editor: TextEditor, tag: string) {
  const driver = (editor.attrs as { composer: ComposerState }).composer.editor;

  if (!driver) return;

  const [start, end] = driver.getSelectionRange();
  const open = `[${tag}]`;

  driver.insertBetween(start, end, `${open}${(editor.value || '').slice(start, end)}[/${tag}]`, false);

  if (start === end) driver.moveCursorTo(start + open.length);
}

export default function addComposerButtons() {
  extend(TextEditor.prototype, 'toolbarItems', function (this: TextEditor, items: ItemList<Mithril.Children>) {
    buttons
      .filter((button) => !button.extension || button.extension in flarum.extensions)
      .forEach(({ tag, icon, tooltip }) => {
        items.add(
          `bbcode-hide-${tag.toLowerCase()}`,
          <TextEditorButton icon={icon} onclick={() => wrapSelection(this, tag)}>
            {app.translator.trans(`datlechin-bbcode-hide-content.forum.composer.${tooltip}`)}
          </TextEditorButton>
        );
      });
  });
}
