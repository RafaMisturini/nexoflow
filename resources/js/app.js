import './bootstrap';

import Alpine from 'alpinejs';
import calendarioPeriodo from './calendario-periodo';

window.Alpine = Alpine;

Alpine.data('calendarioPeriodo', calendarioPeriodo);

Alpine.start();
