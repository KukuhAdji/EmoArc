import './bootstrap';
import { initNeuralBackground } from './neural-bg';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNeuralBackground);
} else {
    initNeuralBackground();
}
