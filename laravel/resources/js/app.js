

import Alpine from 'alpinejs';
import pos from './pos';

window.Alpine = Alpine;

// The till screen is big enough to live in its own file. It is registered
// here as "pos", so the page opens with x-data="pos(...)".
Alpine.data('pos', pos);

Alpine.start();
