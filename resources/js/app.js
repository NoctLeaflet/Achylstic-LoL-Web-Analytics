import Alpine from 'alpinejs';
import { registerCharts } from './charts';
import { registerDraft } from './draft';
import { registerInstall } from './install';
import { registerRecapExport } from './recap-export';
import { registerHeatmap } from './heatmap';
import { registerTimeline } from './timeline';

registerRecapExport(Alpine);
registerCharts(Alpine);
registerDraft(Alpine);
registerInstall(Alpine);
registerTimeline(Alpine);
registerHeatmap(Alpine);

window.Alpine = Alpine;
Alpine.start();
