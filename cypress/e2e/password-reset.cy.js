// Password reset by email code. example.com never gets mail (mail guard), so the full flow
// with a real code is covered by tests/Feature/PasswordResetTest.php.
describe('Password reset', () => {
  beforeEach(() => {
    cy.blockAnalytics();
  });

  it('is linked from the login page', () => {
    cy.visit('/login');
    cy.contains('a', 'Reset it').should('have.attr', 'href').and('match', /\/reset$/);

    // the login form is unchanged
    cy.get('main form input[name="email"]').should('exist');
    cy.get('main form input[name="password"]').should('exist');
    cy.get('main form input[name="login"]').should('exist');
  });

  it('asks for the code after the address and rejects a wrong code', () => {
    cy.visit('/reset');
    // one code per address and hour: a fresh address per run
    cy.uniqueEmail('cy-reset').then((email) => cy.get('input[name="email"]').type(email));

    // the time trap needs a moment between rendering and sending
    cy.wait(2100);
    cy.get('input[name="request"]').click();

    cy.contains('If an account exists for this address').should('be.visible');

    // password managers (Apple Keychain) save the new password for this address, not for the code
    cy.get('main form input[autocomplete="username"]')
      .should('have.attr', 'readonly');
    cy.get('main form input[autocomplete="username"]').invoke('val').should('match', /^cy-reset-.+@example\.com$/);
    cy.get('main form input[autocomplete="one-time-code"]').should('have.attr', 'name', 'code');
    cy.get('input[name="code"]').type('000 000');
    cy.get('input[name="password"]').type('NewPassword1', { log: false });
    cy.get('input[name="complete"]').click();

    cy.contains('Invalid or expired code.').should('be.visible');

    // one code per hour: the page says when the next one is possible instead of a dead end
    cy.contains('You can request a new code in about').should('be.visible');
    cy.contains('a', 'send a new code').should('not.exist');
  });

  it('explains a second request from another browser', () => {
    cy.uniqueEmail('cy-reset').then((email) => {
      const request = () => {
        cy.visit('/reset');
        cy.get('input[name="email"]').type(email);
        cy.wait(2100);
        cy.get('input[name="request"]').click();
      };

      request();
      cy.get('input[name="code"]').should('be.visible');

      // a new browser session: the first code does not work here
      cy.clearCookies();
      request();
      cy.contains('already requested').should('contain', 'You can request a new code in about');
    });
  });
});
