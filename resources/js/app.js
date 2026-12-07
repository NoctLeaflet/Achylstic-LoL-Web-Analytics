import Alpine from 'alpinejs';
import { registerCharts } from './charts';
import { registerDraft } from './draft';
import { registerInstall } from './install';
import { registerRecapExport } from './recap-export';

registerRecapExport(Alpine);
registerCharts(Alpine);
registerDraft(Alpine);
registerInstall(Alpine);

window.Alpine = Alpine;
Alpine.start();
