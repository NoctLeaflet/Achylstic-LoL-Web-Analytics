import Alpine from 'alpinejs';
import { registerAvatar } from './avatar';
import { registerCharts } from './charts';
import { registerDraft } from './draft';
import { registerInstall } from './install';

registerAvatar(Alpine);
registerCharts(Alpine);
registerDraft(Alpine);
registerInstall(Alpine);

window.Alpine = Alpine;
Alpine.start();
