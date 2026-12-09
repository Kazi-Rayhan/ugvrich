import ideaWizard from './idea-wizard';
import ideaTeamScanner from './idea-team-scanner';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('ideaWizard', ideaWizard);
    window.Alpine.data('ideaTeamScanner', ideaTeamScanner);
});
