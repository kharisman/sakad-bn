import './bootstrap';

import Alpine from 'alpinejs';
import richEditor from './rich-editor';

window.Alpine = Alpine;
Alpine.data('richEditor', richEditor);

Alpine.start();
