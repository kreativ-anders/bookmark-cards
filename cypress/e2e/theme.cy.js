// Theme toggle: only light and dark. Without a stored choice the page follows the system setting.
describe('Theme toggle', () => {
  const KEY = 'bookmark.cards.theme';

  // prefers-color-scheme via the Chrome DevTools protocol (cy:test runs in Chrome)
  function systemScheme(value) {
    return Cypress.automation('remote:debugger:protocol', {
      command: 'Emulation.setEmulatedMedia',
      params: { features: [{ name: 'prefers-color-scheme', value: value }] },
    });
  }

  afterEach(() => {
    systemScheme('');
  });

  it('starts with the light system theme and switches to dark and back', () => {
    systemScheme('light');
    cy.clearLocalStorage();
    cy.visit('/');

    cy.get('html').should('not.have.attr', 'data-theme');
    cy.get('#theme-toggle').should('be.visible').and('have.attr', 'data-theme-mode', 'light');

    cy.get('#theme-toggle').click();
    cy.get('html').should('have.attr', 'data-theme', 'dark');
    cy.get('#theme-toggle').should('have.attr', 'data-theme-mode', 'dark');
    cy.window().then((win) => expect(win.localStorage.getItem(KEY)).to.eq('dark'));

    // the choice survives a reload
    cy.reload();
    cy.get('html').should('have.attr', 'data-theme', 'dark');

    // back to the system theme: nothing stored, the page follows the system again
    cy.get('#theme-toggle').click();
    cy.get('html').should('not.have.attr', 'data-theme');
    cy.get('#theme-toggle').should('have.attr', 'data-theme-mode', 'light');
    cy.window().then((win) => expect(win.localStorage.getItem(KEY)).to.be.null);
  });

  it('starts with the dark system theme and switches to light', () => {
    systemScheme('dark');
    cy.clearLocalStorage();
    cy.visit('/');

    cy.get('#theme-toggle').should('be.visible').and('have.attr', 'data-theme-mode', 'dark');

    cy.get('#theme-toggle').click();
    cy.get('html').should('have.attr', 'data-theme', 'light');
    cy.get('#theme-toggle').should('have.attr', 'data-theme-mode', 'light');
    cy.window().then((win) => expect(win.localStorage.getItem(KEY)).to.eq('light'));
  });

  it('has no third state', () => {
    systemScheme('light');
    cy.clearLocalStorage();
    cy.visit('/');

    const seen = new Set();
    for (let i = 0; i < 4; i++) {
      cy.get('#theme-toggle').click().invoke('attr', 'data-theme-mode').then((mode) => seen.add(mode));
    }
    cy.wrap(seen).should((s) => expect([...s].sort()).to.deep.eq(['dark', 'light']));
    cy.get('#theme-toggle .i-system').should('not.exist');
  });
});
