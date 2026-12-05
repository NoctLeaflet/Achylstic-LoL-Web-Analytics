import Alpine from 'alpinejs';
import { registerCharts } from './charts';
import { registerDraft } from './draft';
import { registerInstall } from './install';

registerCharts(Alpine);
registerDraft(Alpine);
registerInstall(Alpine);

window.Alpine = Alpine;
Alpine.start();
