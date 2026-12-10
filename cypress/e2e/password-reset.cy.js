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
    cy.get('input[name="code"]').type('000 000');
    cy.get('input[name="password"]').type('NewPassword1', { log: false });
    cy.get('input[name="complete"]').click();

    cy.contains('Invalid or expired code.').should('be.visible');

    // start over
    cy.contains('a', 'send a new code').click();
    cy.get('input[name="email"]').should('be.visible');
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
      cy.contains('already requested in the last hour').should('be.visible');
    });
  });
});
